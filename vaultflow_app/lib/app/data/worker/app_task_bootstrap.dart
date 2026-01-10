import 'dart:convert';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/tasks/data/datasources/task_storage_datasource.dart';
import 'package:vaultflow_app/core/tasks/domain/ports/task_logger_port.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/background_task.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/db_config.dart';
import 'package:dio/dio.dart';
import 'package:vaultflow_app/features/time/data/interceptors/mock_time_interceptor.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:shared_preferences/shared_preferences.dart';

// Location Dependencies
import 'package:vaultflow_app/core/location/data/datasources/location_datasource.dart';
import 'package:vaultflow_app/core/location/data/repositories/location_repository_impl.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';
import 'package:vaultflow_app/core/location/domain/usecases/get_current_position_usecase.dart';

// Timestamp Dependencies
import 'package:vaultflow_app/core/network/connectivity/connectivity_adapter.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_local_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_local_datasource_impl.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_remote_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_remote_datasource_impl.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/position_remote_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/position_remote_datasource_impl.dart';
import 'package:vaultflow_app/features/timestamp/data/repositories/timestamp_repository_impl.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/features/timestamp/data/tasks/location_background_task.dart';
import 'package:vaultflow_app/features/timestamp/data/tasks/timestamp_sync_background_task.dart';
import 'package:vaultflow_app/features/timestamp/data/tasks/stop_timestamp_background_task.dart';
import 'package:vaultflow_app/features/timestamp/data/tasks/start_timestamp_background_task.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:vaultflow_app/features/auth/auth_config.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_local_datasource.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_remote_datasource.dart';
import 'package:vaultflow_app/features/auth/data/repositories/auth_repository_impl.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/auth/data/interceptors/auth_interceptor.dart';
import 'package:vaultflow_app/features/auth/data/interceptors/token_refresh_interceptor.dart';
import 'package:vaultflow_app/features/timestamp/domain/background/check_shift_late_start_task.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/core/notifications/local/local_notification_datasource.dart';
import 'package:vaultflow_app/core/tasks/domain/services/communication_service.dart';
import 'package:vaultflow_app/core/tasks/data/services/communication_service_impl.dart';

// Logging Dependencies
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_console_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_file_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_remote_datasource.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_routing_repository.dart';
import 'package:vaultflow_app/core/logging/data/repositories/log_routing_repository_impl.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';
import 'package:vaultflow_app/core/logging/data/repositories/log_repository_impl.dart';
import 'package:vaultflow_app/core/logging/data/utils/log_buffer.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/network/interceptors/sanitized_logging_interceptor.dart';
import 'package:vaultflow_app/core/network/interceptors/error_mapping_interceptor.dart';
import 'package:vaultflow_app/core/logging/data/datasources/worker_log_isolate_datasource.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';

// Debug Dependencies
import 'package:vaultflow_app/features/debug/data/datasources/location_debug_local_data_source.dart';
import 'package:vaultflow_app/features/debug/data/datasources/location_debug_remote_data_source.dart';
import 'package:vaultflow_app/features/debug/data/repositories/location_debug_repository_impl.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/location_debug_repository.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/send_debug_position.dart';

/// Bootstrap logic for executing background tasks.
///
/// ## Architecture Note - This Complexity Is NECESSARY
///
/// Worker isolates (WorkManager on Android, BGTaskScheduler on iOS) run
/// in **completely separate isolates** from the main app. They:
///
/// 1. **Cannot access the main GetIt container** - DI must be re-initialized
/// 2. **Cannot share singletons** with the main app isolate
/// 3. **Have no Flutter context** - UI-related dependencies are unavailable
///
/// This class exists to:
/// - Initialize a minimal DI container for the worker isolate
/// - Register only the dependencies needed for the specific task
/// - Provide a consistent execution pattern with proper metrics tracking
///
/// **DO NOT simplify this** - the layering is required by the isolate model.
///
/// See: `protocols/WORKER_PROTOCOL_V1.json` - "important_clarification"
/// See: `protocols/architecture/FEATURE_IMPLEMENTATION_PROTOCOL_V3.json` - "WORKER_ISOLATE_DI"
class AppTaskBootstrap {
  static Future<bool> execute({
    required String task,
    required Map<String, dynamic>? inputData,
    required TaskLoggerPort logger,
  }) async {
    final getIt = GetIt.I;

    try {
      // 2. Resolve Task Logic first (we need it for dependencies)
      // Remove suffixes like _immediate or _forced to get the base task ID
      final logicalTaskId =
          task.replaceAll(RegExp(r'(_immediate|_forced.*)$'), '');

      // 1. Initialize Core Dependencies (Database, Network, Prefs)
      await initializeDependencies(getIt, logger, logicalTaskId);

      // 3. Update Metrics (Start)
      final taskStorage = getIt<TaskStorageDataSource>();
      await taskStorage.incrementExecutionCount(logicalTaskId);
      await taskStorage.updateLastRunTime(logicalTaskId, DateTime.now());
      await taskStorage.saveLastStatus(logicalTaskId, 'RUNNING');

      bool success = false;
      try {
        switch (logicalTaskId) {
          case 'location_tracking':
            success = await _runLocationTask(getIt, logger);
            break;
          case 'timestamp_sync':
            success = await _runTimestampSyncTask(getIt, logger);
            break;
          case 'check_shift_late_start':
            success = await _runCheckShiftLateStartTask(getIt, logger);
            break;
          case 'stop_timestamp':
            success = await _runStopTimestampTask(getIt, logger);
            break;
          case 'start_timestamp':
            success = await _runStartTimestampTask(getIt, logger);
            break;
          default:
            logger.warning('Unknown task ID: $logicalTaskId');
            success = true;
        }
        await taskStorage.saveLastStatus(
            logicalTaskId, success ? 'SUCCESS' : 'FAILURE');
      } catch (e) {
        await taskStorage.saveLastStatus(logicalTaskId, 'ERROR');
        rethrow;
      }

      if (success) {
        // Notify main app to refresh data
        if (getIt.isRegistered<CommunicationService>()) {
          getIt<CommunicationService>().sendToMain('REFRESH');
        }
      }

      if (getIt.isRegistered<LogRepository>()) {
        await getIt<LogRepository>().flush();
      }

      return success;
    } catch (e, st) {
      logger.error('Critical error in background task execution',
          error: e, stackTrace: st);
      return false; // Return false to trigger retry
    }
  }

  static Future<void> initializeDependencies(
      GetIt sl, TaskLoggerPort logger, String taskId) async {
    // --- Core Dependencies (Persisted) ---
    if (!sl.isRegistered<AppDatabase>()) {
      await AppConfig.initialize();

      // Database
      final dbConfig = DatabaseConfig.production();
      final database = await AppDatabase.create(dbConfig);
      sl.registerLazySingleton<AppDatabase>(() => database);

      // SharedPreferences
      final prefs = await SharedPreferences.getInstance();
      sl.registerLazySingleton(() => prefs);

      // Task Storage
      sl.registerLazySingleton(() => TaskStorageDataSource(prefs));

      // Communication Service
      if (!sl.isRegistered<CommunicationService>()) {
        sl.registerLazySingleton<CommunicationService>(
            () => CommunicationServiceImpl());
      }
    }

    // --- Logging Dependencies (Ensure Registered) ---
    if (!sl.isRegistered<LogMessageUseCase>()) {
      sl.registerLazySingleton(() => LogConsoleDataSource());
      sl.registerLazySingleton(() => LogFileDataSource());
      sl.registerLazySingleton(() => LogRemoteDataSource());
      sl.registerLazySingleton<LogRoutingRepository>(
          () => LogRoutingRepositoryImpl());

      // Register the Worker Log Delegate (Isolate Communication)
      sl.registerLazySingleton<WorkerLogService>(
          () => WorkerLogIsolateDataSource(communicationService: sl()));

      sl.registerLazySingleton<LogRepository>(() {
        late LogRepositoryImpl repository;
        final communicationService = sl<CommunicationService>();

        final buffer = LogBuffer(onFlush: (entries) async {
          // First, let the repository handle console/file/remote sinks
          await repository.onFlush(entries);

          // Then, forward ALL logs to main isolate via CommunicationService
          // so they get persisted in the main app database with full structure
          _forwardLogsToMainIsolate(entries, communicationService);
        });
        repository = LogRepositoryImpl(
          dao: null, // Disable direct DB access to prevent locks/schema issues
          buffer: buffer,
          routingRepository: sl<LogRoutingRepository>(),
          consoleDataSource: sl<LogConsoleDataSource>(),
          fileDataSource: sl<LogFileDataSource>(),
          remoteDataSource: sl<LogRemoteDataSource>(),
          workerDelegate: sl<WorkerLogService>(), // Delegate to Main Isolate
          defaultWorkerName: taskId,
          defaultOrigin: LogOrigin.worker,
        );
        return repository;
      });

      sl.registerLazySingleton(() => LogMessageUseCase(sl<LogRepository>()));
    }

    // --- Network (Dio) - Register first, configure interceptors LATER ---
    if (!sl.isRegistered<Dio>()) {
      sl.registerLazySingleton<Dio>(() {
        final normalizedBase = AppConfig.normalizedApiUrl;
        return Dio(BaseOptions(
          baseUrl: normalizedBase,
          connectTimeout: const Duration(seconds: 30),
          receiveTimeout: const Duration(seconds: 30),
        ));
      });
    }

    // --- Auth Dependencies (must be registered BEFORE Dio interceptors) ---
    if (!sl.isRegistered<FlutterSecureStorage>()) {
      sl.registerLazySingleton(() => const FlutterSecureStorage());
    }
    if (!sl.isRegistered<AuthConfig>()) {
      sl.registerLazySingleton<AuthConfig>(() => const AuthConfig());
    }

    // Always re-register Repositories/DataSources that might change logic
    if (sl.isRegistered<AuthLocalDataSource>()) {
      sl.unregister<AuthLocalDataSource>();
    }
    sl.registerLazySingleton<AuthLocalDataSource>(
        () => AuthLocalDataSourceImpl(secureStorage: sl()));

    if (sl.isRegistered<AuthRemoteDataSource>()) {
      sl.unregister<AuthRemoteDataSource>();
    }
    sl.registerLazySingleton<AuthRemoteDataSource>(
        () => AuthRemoteDataSourceImpl(
              dio: sl(),
              logger: sl<LogMessageUseCase>(),
            ));

    if (sl.isRegistered<AuthRepository>()) {
      sl.unregister<AuthRepository>();
    }
    sl.registerLazySingleton<AuthRepository>(() => AuthRepositoryImpl(
          remoteDataSource: sl(),
          localDataSource: sl(),
          config: sl(),
          logger: sl<LogMessageUseCase>(),
          db: sl(),
          sharedPreferences: sl(),
          notificationPort: sl<NotificationPort>(),
        ));

    // --- Mock Time Interceptor ---
    if (!sl.isRegistered<MockTimeInterceptor>()) {
      sl.registerLazySingleton<MockTimeInterceptor>(
        () => MockTimeInterceptor(sl<SharedPreferences>()),
      );
    }

    // --- Configure Dio Interceptors (AFTER Auth dependencies are registered) ---
    final dio = sl<Dio>();
    dio.interceptors.clear();
    dio.interceptors.add(AuthInterceptor(
      localDataSource: sl<AuthLocalDataSource>(),
    ));
    // Token refresh interceptor - handles 401 and refreshes token automatically
    dio.interceptors.add(TokenRefreshInterceptor(
      localDataSource: sl<AuthLocalDataSource>(),
      baseUrl: AppConfig.normalizedApiUrl,
      logger: sl<LogMessageUseCase>(),
      mockTimeInterceptor: sl<MockTimeInterceptor>(),
      onSessionExpired: null, // Worker can't navigate, just log
    ));
    // Add Sanitized Logging Interceptor for success responses
    dio.interceptors.add(SanitizedLoggingInterceptor(
      logger: sl<LogMessageUseCase>(),
      workerName: taskId,
    ));
    // Add Error Mapping Interceptor - logs HTTP errors BEFORE throwing
    dio.interceptors.add(ErrorMappingInterceptor(
      logger: sl<LogMessageUseCase>(),
      workerName: taskId,
    ));

    // --- Timestamp Dependencies ---
    if (!sl.isRegistered<ConnectivityAdapter>()) {
      sl.registerLazySingleton(() => ConnectivityAdapter());
    }

    // Re-register Timestamp dependencies
    if (sl.isRegistered<TimestampRepository>()) {
      sl.unregister<TimestampRepository>();
    }
    // ... we need to unregister dependencies if we unregister the repository?
    // Not strictly necessary if they are stateless, but safer.

    if (sl.isRegistered<TimestampLocalDataSource>()) {
      sl.unregister<TimestampLocalDataSource>();
    }
    sl.registerLazySingleton<TimestampLocalDataSource>(() =>
        TimestampLocalDataSourceImpl(dao: sl<AppDatabase>().timestampDaoImpl));

    if (sl.isRegistered<TimestampRemoteDataSource>()) {
      sl.unregister<TimestampRemoteDataSource>();
    }
    sl.registerLazySingleton<TimestampRemoteDataSource>(
        () => TimestampRemoteDataSourceImpl(dio: sl()));

    if (sl.isRegistered<PositionRemoteDataSource>()) {
      sl.unregister<PositionRemoteDataSource>();
    }
    sl.registerLazySingleton<PositionRemoteDataSource>(
        () => PositionRemoteDataSourceImpl(
              dio: sl(),
              logger: sl<LogMessageUseCase>(),
            ));

    sl.registerLazySingleton<TimestampRepository>(() => TimestampRepositoryImpl(
          remoteDataSource: sl(),
          positionRemoteDataSource: sl(),
          localDataSource: sl(),
          connectivity: sl(),
          authRepository: sl(),
          logger: sl<LogMessageUseCase>(),
        ));

    // --- Tasks and Other UseCases (Factories or Singletons) ---
    if (!sl.isRegistered<NotificationPort>()) {
      sl.registerLazySingleton<NotificationPort>(
          () => LocalNotificationDataSource());
    }

    // --- Debug Module (for Worker Actions) ---
    if (!sl.isRegistered<LocationDebugLocalDataSource>()) {
      sl.registerLazySingleton<LocationDebugLocalDataSource>(
          () => LocationDebugLocalDataSourceImpl(
                timestampLocalDataSource: sl(),
                locationRepository: sl(),
              ));
    }
    if (!sl.isRegistered<LocationDebugRemoteDataSource>()) {
      sl.registerLazySingleton<LocationDebugRemoteDataSource>(
          () => LocationDebugRemoteDataSourceImpl(repository: sl()));
    }
    if (!sl.isRegistered<LocationDebugRepository>()) {
      sl.registerLazySingleton<LocationDebugRepository>(
          () => LocationDebugRepositoryImpl(
                localDataSource: sl(),
                remoteDataSource: sl(),
              ));
    }
    if (!sl.isRegistered<SendDebugPosition>()) {
      sl.registerLazySingleton(() => SendDebugPosition(sl()));
    }

    // Re-register Tasks (Factory) to capture new deps
    // Assuming Factory registration doesn't need unregister?
    // GetIt allows re-registering factory? unregister first is safer.
    // Actually, factory logic runs ON access. So if dependencies (sl()) are fresh, it's fine.
    // But we re-registered the singleton dependencies (AuthRepository etc).
    // So `sl()` inside factory should resolve to new instances.

    // Just ensure they are registered (factory doesn't hold state).
    // registerFactory overwrites? No, usually throws if exists.
    // We'll leave factory registration if already registered, assuming logic hasn't changed.
    if (!sl.isRegistered<LocationBackgroundTask>()) {
      sl.registerFactory(() => LocationBackgroundTask(
            getCurrentPositionUseCase: sl(),
            timestampRepository: sl(),
            logger: sl<LogMessageUseCase>(),
          ));
    }
    if (!sl.isRegistered<TimestampSyncBackgroundTask>()) {
      sl.registerFactory(() => TimestampSyncBackgroundTask(
            timestampRepository: sl(),
            logger: sl<LogMessageUseCase>(),
          ));
    }
    if (!sl.isRegistered<CheckShiftLateStartTask>()) {
      sl.registerFactory<CheckShiftLateStartTask>(() => CheckShiftLateStartTask(
            sl(),
            sl(),
            sl<LogMessageUseCase>(),
          ));
    }
    if (!sl.isRegistered<StopTimestampBackgroundTask>()) {
      sl.registerFactory(() => StopTimestampBackgroundTask(
            getCurrentPositionUseCase: sl(),
            timestampRepository: sl(),
            logger: sl<LogMessageUseCase>(),
          ));
    }
    if (!sl.isRegistered<StartTimestampBackgroundTask>()) {
      sl.registerFactory(() => StartTimestampBackgroundTask(
            getCurrentPositionUseCase: sl(),
            timestampRepository: sl(),
            logger: sl<LogMessageUseCase>(),
          ));
    }

    // Location Deps
    if (sl.isRegistered<LocationDataSource>())
      sl.unregister<LocationDataSource>();
    sl.registerLazySingleton<LocationDataSource>(
        () => LocationDataSourceImpl());

    if (sl.isRegistered<LocationRepository>())
      sl.unregister<LocationRepository>();
    sl.registerLazySingleton<LocationRepository>(
        () => LocationRepositoryImpl(dataSource: sl()));

    if (!sl.isRegistered<GetCurrentPositionUseCase>()) {
      sl.registerLazySingleton(() => GetCurrentPositionUseCase(sl()));
    }
  }

  static Future<bool> _runTask<T extends BackgroundTask>(
      GetIt sl, TaskLoggerPort logger, String taskName) async {
    try {
      final task = sl<T>();
      final result = await task.execute();

      if (result.success) {
        return true;
      } else {
        logger.error('$taskName failed: ${result.message}',
            error: result.error, stackTrace: result.stackTrace);
        return false;
      }
    } catch (e, st) {
      logger.error('Unexpected error running $taskName',
          error: e, stackTrace: st);
      return false;
    }
  }

  static Future<bool> _runLocationTask(GetIt sl, TaskLoggerPort logger) async {
    return _runTask<LocationBackgroundTask>(sl, logger, 'Location Task');
  }

  static Future<bool> _runTimestampSyncTask(
      GetIt sl, TaskLoggerPort logger) async {
    return _runTask<TimestampSyncBackgroundTask>(
        sl, logger, 'Timestamp Sync Task');
  }

  static Future<bool> _runCheckShiftLateStartTask(
      GetIt sl, TaskLoggerPort logger) async {
    return _runTask<CheckShiftLateStartTask>(
        sl, logger, 'Check Shift Late Start Task');
  }

  static Future<bool> _runStopTimestampTask(
      GetIt sl, TaskLoggerPort logger) async {
    return _runTask<StopTimestampBackgroundTask>(
        sl, logger, 'Stop Timestamp Task');
  }

  static Future<bool> _runStartTimestampTask(
      GetIt sl, TaskLoggerPort logger) async {
    return _runTask<StartTimestampBackgroundTask>(
        sl, logger, 'Start Timestamp Task');
  }

  /// Forwards log entries to the main isolate via CommunicationService.
  /// The main isolate will persist them to the database with full structure.
  static void _forwardLogsToMainIsolate(
      List<LogEntry> entries, CommunicationService communicationService) {
    for (final entry in entries) {
      // Serialize data as JSON to preserve structure (for HTTP request/response)
      String? serializedData;
      if (entry.data != null) {
        try {
          serializedData = jsonEncode(entry.data);
        } catch (_) {
          serializedData = entry.data.toString();
        }
      }

      final payload = {
        'type': 'WORKER_LOG',
        'worker': entry.workerName ?? entry.loggerName ?? 'BackgroundWorker',
        'message': entry.message,
        'timestamp': entry.timestamp.toIso8601String(),
        'level': entry.level.name,
        'category': entry.category,
        'origin': entry.origin.name,
        'error': entry.error?.toString(),
        'stackTrace': entry.stackTrace?.toString(),
        'data': serializedData, // JSON string that preserves structure
      };

      // Fire and forget - send to main isolate
      communicationService.sendToMain(payload);
    }
  }
}

