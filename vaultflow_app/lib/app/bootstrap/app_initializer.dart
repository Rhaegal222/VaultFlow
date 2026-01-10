// lib/app/app_initializer.dart
import 'dart:async';
import 'dart:convert';
import 'package:dartz/dartz.dart' as dartz;
import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/firebase_options.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/app/config/logging_profiles.dart';
import 'package:vaultflow_app/core/logging/logging_config.dart';

import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/app/di/app_bindings.dart';
import 'package:vaultflow_app/app/di/app_modules.dart';
import 'package:vaultflow_app/core/tasks/domain/services/communication_service.dart';
import 'package:vaultflow_app/core/tasks/domain/services/foreground_service.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guards.dart';
import 'package:vaultflow_app/core/tasks/infrastructure/background_task_service.dart';
import 'package:vaultflow_app/app/data/worker/app_worker_entry_point.dart';
import 'package:vaultflow_app/app/data/worker/app_foreground_task_handler.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/notifications/local/local_notification_datasource.dart';
import 'package:vaultflow_app/core/notifications/permission/notification_permission_service.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_connection_manager.dart';
import 'package:vaultflow_app/features/support/notifications/support_notification_handler.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_message_handler.dart';
import 'package:vaultflow_app/core/notifications/push/push_token_refresh_handler.dart';
import 'package:vaultflow_app/core/notifications/push/register_push_token_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:vaultflow_app/core/infrastructure/battery_optimization_service.dart';
import 'package:permission_handler/permission_handler.dart';

import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';

typedef BootstrapHook = Future<void> Function();

class AppInitializer {
  static const _source = 'AppInitializer';

  static bool _bootstrapped = false;
  static bool get isBootstrapped => _bootstrapped;

  static BootstrapHook? onBeforeBootstrap;
  static BootstrapHook? onAfterBootstrap;

  static Future<void> bootstrap() async {
    if (_bootstrapped) return;

    WidgetsFlutterBinding.ensureInitialized();
    await _initFirebase();
    await _initConfig();
    await _initServices();
    _initGuards();
    _installGlobalErrorHandlers();
    _initIsolateCommunication();
    _initRealtimeNotifications();
    await _initPushNotifications();

    if (onBeforeBootstrap != null) {
      await onBeforeBootstrap!.call();
    }
    if (onAfterBootstrap != null) {
      await onAfterBootstrap!.call();
    }

    await _initUser();

    // Run initial system health checks to detect issues early
    // (connectivity, location, time sync, etc.)
    // Fire and forget to avoid blocking startup
    _runSystemHealthChecks();

    _bootstrapped = true;
  }

  static Future<void> _runSystemHealthChecks() async {
    try {
      final systemHealthCubit = GetIt.I.get<SystemHealthCubit>();
      await systemHealthCubit.checkHealth();
    } catch (e, st) {
      GetIt.I<LogMessageUseCase>().error(
        'System health checks failed [$_source] ❌',
        error: e,
        stackTrace: st,
      );
      // Don't rethrow - app should continue even if checks fail
    }
  }

  static Future<void> bootstrapAndRun(Widget app) async {
    await runGuarded(() async {
      await bootstrap();
      runApp(app);
    });
  }

  static Future<void> runGuarded(Future<void> Function() body) {
    final c = Completer<void>();
    runZonedGuarded(() async {
      await body();
      if (!c.isCompleted) c.complete();
    }, (error, stack) {
      try {
        GetIt.I<LogMessageUseCase>().error(
            'Unhandled error in zone [$_source] 💥',
            error: error,
            stackTrace: stack);
      } catch (_) {
        debugPrint('$_source \tUnhandled error: $error\n$stack');
      } finally {
        if (!c.isCompleted) c.complete();
      }
    });
    return c.future;
  }

  static Future<void> teardown() async {
    GetIt.I<LogMessageUseCase>().info('Teardown... [$_source] 🧹');
    await GetIt.I.reset();
    _bootstrapped = false;
  }

  static Future<void> _initConfig() async {
    await AppConfig.initialize();

    // Inject app-specific logging profiles into Core
    LoggingConfig.routingRules = AppLoggingProfiles.routingRules;
    LoggingConfig.workerProfiles = AppLoggingProfiles.workerProfiles;
  }

  static Future<void> _initFirebase() async {
    try {
      await Firebase.initializeApp(
        options: DefaultFirebaseOptions.currentPlatform,
      );
      debugPrint('$_source: Firebase initialized successfully 🔥');
    } catch (e) {
      debugPrint('$_source: Firebase initialization failed: $e');
      // Don't rethrow - app can continue without push notifications
    }
  }

  static Future<void> _initServices() async {
    final sl = GetIt.instance;

    // 1. App Bindings (Database, etc.)
    await initAppBindings(sl);
    final db = sl<AppDatabase>();

    // 1.1 Validate Database Integrity BEFORE registering modules
    final isValid = await db.validateDatabaseSchema();
    if (!isValid) {
      debugPrint(
          '🚨 Database Schema Mismatch detected. Attempting gentle repair... [$_source] 🛠️');

      // Gentle Repair: Drop only extra tables. Keep user session intact.
      await db.repairDatabaseSchema();

      debugPrint('✅ Database repair attempt completed [$_source]');
    }

    // 1.2 Seed Static Data (Safe to call now)
    await db.seedStaticData();

    // 2. Register Feature Modules
    debugPrint('🧩 [DI] Registering Feature Modules...');
    for (final module in AppModules.activeModules) {
      debugPrint('  ├─ Registering: ${module.id}');
      await module.registerDependencies(sl, db);
    }
    debugPrint('  └─ All modules registered.');

    // Initialize Foreground Service Entry Point
    if (sl.isRegistered<ForegroundService>()) {
      final service = sl<ForegroundService>();
      service.setEntryPoint(appForegroundEntryPoint);
      await service.initialize(
        channelId: 'kms_foreground_service',
        channelName: 'KMS Location Tracking',
        channelDescription: 'Running in background for location tracking',
        iconName: 'ic_notification', // maps to @mipmap/ic_launcher
        buttons: kDebugMode ? ['Invia Pos', 'Termina'] : ['Termina'],
      );
    }

    // 3. Notification Bindings
    // NotificationModule is now in AppModules, so it's handled above.

    // Initialize Local Notifications
    try {
      final localNotificationPort = GetIt.I.get<NotificationPort>();
      if (localNotificationPort is LocalNotificationDataSource) {
        await localNotificationPort.initialize();

        // Listen for notification taps
        localNotificationPort.onNotificationTap.listen((payload) {
          _handleNotificationTap(payload);
        });

        // Request notification permissions (Android 13+)
        final permissionService = GetIt.I.get<NotificationPermissionService>();
        final status = await permissionService.status;
        if (status != PermissionStatus.granted) {
          await permissionService.requestPermission();
        }
      }
    } catch (e, st) {
      GetIt.I<LogMessageUseCase>().error(
          'Failed to initialize local notifications [$_source] ❌',
          error: e,
          stackTrace: st);
      // Don't rethrow - app can continue without notifications
    }

    // Initialize and schedule background tasks
    try {
      final bgTaskService = GetIt.I.get<BackgroundTaskService>();
      await bgTaskService.initialize(
        callbackDispatcher: appWorkerEntryPoint,
      );
      await bgTaskService.scheduleAllTasks();
    } catch (e, st) {
      GetIt.I<LogMessageUseCase>().error(
          'Failed to initialize background tasks [$_source] ❌',
          error: e,
          stackTrace: st);
      // Don't rethrow - app can continue without background tasks
    }
  }

  static Future _initUser() async {
    try {
      final authRepo = GetIt.I<AuthRepository>();

      final sessionResult = await authRepo.checkAuthStatus().timeout(
        const Duration(seconds: 15),
        onTimeout: () async {
          GetIt.I<LogMessageUseCase>()
              .warning('Restore session timeout ⏱️ [$_source]');
          return const dartz.Left(CacheFailure('Session restore timeout'));
        },
      );

      sessionResult.fold(
        (failure) {
          // No session or expired - silent logic
        },
        (user) {
          // Sync UserProfileCubit state so AuthGuard sees loggedIn=true
          GetIt.I<UserProfileCubit>().restoreSession(user);

          // Request battery optimization exemption (Samsung/OneUI)
          // Fire and forget - don't block app startup
          GetIt.I<BatteryOptimizationService>().requestExemptionIfNeeded();
        },
      );
    } catch (e, st) {
      GetIt.I<LogMessageUseCase>().error('Session restore failed [$_source] ❌',
          error: e, stackTrace: st);
    }
  }

  static void _initGuards() {
    Guards.bootstrap();
  }

  static void _initRealtimeNotifications() {
    try {
      // Start Connection Manager
      if (GetIt.I.isRegistered<ReverbConnectionManager>()) {
        GetIt.I<ReverbConnectionManager>().start();
      }

      // Initialize Message Handlers
      if (GetIt.I.isRegistered<SupportNotificationHandler>()) {
        GetIt.I<SupportNotificationHandler>().initialize();
      }
    } catch (e) {
      debugPrint('$_source: Failed to start Reverb system: $e');
    }
  }

  static Future<void> _initPushNotifications() async {
    try {
      // Initialize Message Handler (Presentation options etc)
      if (GetIt.I.isRegistered<NotificationMessageHandler>()) {
        await GetIt.I<NotificationMessageHandler>().initialize();
      }

      // Initialize Token Refresh Handler
      if (GetIt.I.isRegistered<PushTokenRefreshHandler>()) {
        GetIt.I<PushTokenRefreshHandler>().initialize();
      }

      // Perform initial token registration
      if (GetIt.I.isRegistered<RegisterPushTokenUseCase>()) {
        await GetIt.I<RegisterPushTokenUseCase>().call();
      }
    } catch (e) {
      debugPrint('$_source: Failed to initialize Push Notifications: $e');
    }
  }

  static void _installGlobalErrorHandlers() {
    FlutterError.onError = (FlutterErrorDetails details) {
      final exception = details.exception;
      final message = exception.toString();
      if (kDebugMode) {
        final isGlobalKeyError = message.contains('Duplicate GlobalKey') ||
            message.contains('Multiple widgets used the same GlobalKey') ||
            message.contains('LabeledGlobalKey') ||
            message.contains('GlobalObjectKey');
        if (isGlobalKeyError) {
          debugPrint('⚠️ Duplicate GlobalKey ignored (known go_router bug)');
          return;
        }
      }
      try {
        GetIt.I<LogMessageUseCase>().error(
            'FlutterError: ${details.exceptionAsString()} [$_source] 🐞',
            error: details.exception,
            stackTrace: details.stack);
      } catch (_) {
        if (kDebugMode) {
          debugPrint('[FlutterError] ${details.exception}\n${details.stack}');
        }
      }
    };

    PlatformDispatcher.instance.onError = (error, stack) {
      try {
        GetIt.I<LogMessageUseCase>().error(
            'PlatformDispatcher error [$_source] 🐞',
            error: error,
            stackTrace: stack);
      } catch (_) {
        if (kDebugMode) {
          debugPrint('[PlatformError] $error\n$stack');
        }
      }
      return true;
    };
  }

  static void _initIsolateCommunication() {
    // If TasksModule is not loaded or CommunicationService not registered, skip.
    if (!GetIt.I.isRegistered<CommunicationService>()) return;

    final communicationService = GetIt.I<CommunicationService>();
    communicationService.initialize();

    communicationService.messageStream.listen((message) {
      if (message == 'REFRESH') {
        _handleRefreshSignal();
      } else if (message is Map && message['type'] == 'WORKER_LOG') {
        // Handle log entry from worker - save to database with full details
        try {
          final timestamp =
              DateTime.tryParse(message['timestamp'] ?? '') ?? DateTime.now();

          // Parse log level from string
          final levelName = message['level'] as String? ?? 'info';
          final level = LogLevel.values.firstWhere(
            (l) => l.name == levelName,
            orElse: () => LogLevel.info,
          );

          // Parse origin from string
          final originName = message['origin'] as String? ?? 'worker';
          final origin = LogOrigin.values.firstWhere(
            (o) => o.name == originName,
            orElse: () => LogOrigin.worker,
          );

          // Parse data from JSON string (sent by worker via jsonEncode)
          Map<String, dynamic>? data;
          if (message['data'] != null) {
            try {
              data = jsonDecode(message['data'] as String)
                  as Map<String, dynamic>?;
            } catch (_) {
              // If parsing fails, store as simple string in data map
              data = {'raw': message['data']};
            }
          }

          final entry = LogEntry(
            message: message['message'] ?? 'Unknown message',
            level: level,
            timestamp: timestamp,
            origin: origin,
            workerName: message['worker'],
            category: message['category'],
            error: message['error'],
            stackTrace: message['stackTrace'] != null
                ? StackTrace.fromString(message['stackTrace'])
                : null,
            data: data,
          );

          // Use LogRepository to persist to database
          GetIt.I<LogRepository>().log(entry);
        } catch (e) {
          debugPrint('$_source: Failed to save worker log: $e');
        }
      } else if (message is Map && message['type'] == 'SAVE_POSITION') {
        // Handle position from background worker - save locally + sync
        _handleSavePosition(message);
      }
    });
  }

  static Future<void> _handleSavePosition(Map<dynamic, dynamic> message) async {
    try {
      final posData = message['position'] as Map<dynamic, dynamic>?;
      if (posData == null) {
        debugPrint('$_source: SAVE_POSITION received without position data');
        return;
      }

      final position = UserPosition(
        latitude: (posData['latitude'] as num).toDouble(),
        longitude: (posData['longitude'] as num).toDouble(),
        timestamp: DateTime.tryParse(posData['timestamp']?.toString() ?? '') ??
            DateTime.now(),
        accuracy: (posData['accuracy'] as num?)?.toDouble() ?? 0.0,
        altitude: (posData['altitude'] as num?)?.toDouble() ?? 0.0,
        altitudeAccuracy:
            (posData['altitudeAccuracy'] as num?)?.toDouble() ?? 0.0,
        heading: (posData['heading'] as num?)?.toDouble() ?? 0.0,
        headingAccuracy:
            (posData['headingAccuracy'] as num?)?.toDouble() ?? 0.0,
        speed: (posData['speed'] as num?)?.toDouble() ?? 0.0,
        speedAccuracy: (posData['speedAccuracy'] as num?)?.toDouble() ?? 0.0,
        isMocked: posData['isMocked'] as bool? ?? false,
      );

      // Save via repository (handles local save + API sync)
      if (GetIt.I.isRegistered<TimestampRepository>()) {
        final result = await GetIt.I<TimestampRepository>().savePosition(
          position: position,
        );

        result.fold(
          (failure) {
            debugPrint('$_source: Position queued/skipped: ${failure.message}');
          },
          (_) {
            debugPrint('$_source: Position saved successfully');
          },
        );
      }
    } catch (e, stack) {
      debugPrint('$_source: Failed to handle SAVE_POSITION: $e');
      debugPrintStack(stackTrace: stack);
    }
  }

  static void _handleNotificationTap(String? payload) {
    if (payload == null) return;
    try {
      final data = jsonDecode(payload);
      debugPrint('$_source: Handling notification tap with payload: $data');

      // Check for supported notification types
      if (data['type'] == 'new_issue') {
        // Navigate to Support Issues list
        // TODO: If a detailed route exists (e.g. /profile/support/issues/:id), use it.
        // For now, we navigate to the list.
        NavigationService.I.pushSafe(Routes.profileSupportSupportIssues);
      }
    } catch (e) {
      debugPrint('$_source: Failed to handle notification tap navigation: $e');
    }
  }

  static Future<void> _handleRefreshSignal() async {
    // Reload critical data when worker finishes
    try {
      // 1. Refresh Timestamp/Activities
      if (GetIt.I.isRegistered<TimestampRepository>()) {
        // final repo = GetIt.I<TimestampRepository>();
        // Trigger a refresh (implementation depends on how UI listens,
        // usually via Stream or by invalidating cache)
        // For now, we can perhaps re-fetch active timestamp if we have a global manager
        // or just rely on the fact that next UI interaction hits DB.

        // Better: Dispatch to SystemHealth or UserProfile if they hold state.

        // If getting active timestamp is cached, we might need to clear cache.
        // Assuming repository handles live data or we need to notify generic listeners.
      }

      debugPrint('$_source: Processed generic REFRESH signal.');
    } catch (e) {
      debugPrint('$_source: Failed on refresh signal: $e');
    }
  }
}

