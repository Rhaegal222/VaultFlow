import 'package:dio/dio.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/config/feature_flags.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/device_info_service.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/core/notifications/data/datasources/notification_preferences_local_datasource.dart';
import 'package:vaultflow_app/core/notifications/data/datasources/push_remote_datasource.dart';
import 'package:vaultflow_app/core/notifications/data/repositories/notification_preferences_repository_impl.dart';
import 'package:vaultflow_app/core/notifications/data/repositories/push_repository_impl.dart';
import 'package:vaultflow_app/core/notifications/domain/repositories/notification_preferences_repository.dart';
import 'package:vaultflow_app/core/notifications/domain/repositories/push_repository.dart';
import 'package:vaultflow_app/core/notifications/domain/usecases/get_notification_preferences_usecase.dart';
import 'package:vaultflow_app/core/notifications/domain/usecases/save_notification_preferences_usecase.dart';
import 'package:vaultflow_app/core/notifications/handlers/firebase_message_handler.dart';
import 'package:vaultflow_app/core/notifications/handlers/notification_click_handler.dart';
import 'package:vaultflow_app/core/notifications/handlers/reverb_subscription_manager.dart';
import 'package:vaultflow_app/core/notifications/local/local_notification_datasource.dart';
import 'package:vaultflow_app/core/notifications/permission/notification_permission_service.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_message_handler.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/core/notifications/ports/push_token_port.dart';
import 'package:vaultflow_app/core/notifications/push/push_token_datasource.dart';
import 'package:vaultflow_app/core/notifications/push/push_token_refresh_handler.dart';
import 'package:vaultflow_app/core/notifications/push/register_push_token_usecase.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_client.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_connection_manager.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_channel_service.dart';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/core/notifications/routing/notification_router.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_local_datasource.dart';
import 'package:shared_preferences/shared_preferences.dart';

class NotificationModule extends FeatureModule {
  @override
  String get id => 'notification';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // ===========================================================================
    // FIREBASE-DEPENDENT REGISTRATIONS
    // Only register if Firebase is enabled in FeatureFlags
    // ===========================================================================

    if (FeatureFlags.firebaseEnabled) {
      // PushTokenPort - Firebase implementation
      if (!sl.isRegistered<PushTokenPort>()) {
        sl.registerLazySingleton<PushTokenPort>(
          () => PushTokenDataSource(
              firebaseMessaging: FirebaseMessaging.instance),
        );
      }

      // NotificationMessageHandler - Firebase implementation
      if (!sl.isRegistered<NotificationMessageHandler>()) {
        sl.registerLazySingleton<NotificationMessageHandler>(
          () => FirebaseMessageHandler(
              firebaseMessaging: FirebaseMessaging.instance),
        );
      }
    } else {
      if (FeatureFlags.logFeatureFlagDecisions) {
        debugPrint(
            '[NotificationModule] 🚫 Firebase disabled - skipping PushTokenPort, NotificationMessageHandler');
      }
    }

    // ===========================================================================
    // LOCAL NOTIFICATIONS (Always available)
    // ===========================================================================

    // NotificationPort - Local notifications implementation
    if (!sl.isRegistered<NotificationPort>()) {
      sl.registerLazySingleton<NotificationPort>(
        () => LocalNotificationDataSource(
          plugin: FlutterLocalNotificationsPlugin(),
        ),
      );
    }

    // ===========================================================================
    // PERMISSIONS
    // ===========================================================================

    if (!sl.isRegistered<NotificationPermissionService>()) {
      sl.registerLazySingleton(
        () => NotificationPermissionService(),
      );
    }

    // ===========================================================================
    // PUSH INFRASTRUCTURE (Firebase-dependent)
    // ===========================================================================

    if (FeatureFlags.firebaseEnabled) {
      // Push Remote DataSource
      if (!sl.isRegistered<PushRemoteDataSource>()) {
        sl.registerLazySingleton<PushRemoteDataSource>(
          () => PushRemoteDataSourceImpl(dio: sl<Dio>()),
        );
      }

      // Push Repository
      if (!sl.isRegistered<PushRepository>()) {
        sl.registerLazySingleton<PushRepository>(
          () =>
              PushRepositoryImpl(remoteDataSource: sl<PushRemoteDataSource>()),
        );
      }

      // Device Info Service
      if (!sl.isRegistered<DeviceInfoService>()) {
        sl.registerLazySingleton(() => DeviceInfoService());
      }

      // Register Push Token UseCase
      if (!sl.isRegistered<RegisterPushTokenUseCase>()) {
        sl.registerLazySingleton(
          () => RegisterPushTokenUseCase(
            sl<PushRepository>(),
            sl<PushTokenPort>(),
            sl<DeviceInfoService>(),
          ),
        );
      }

      // Push Token Refresh Handler
      if (!sl.isRegistered<PushTokenRefreshHandler>()) {
        sl.registerLazySingleton(
          () => PushTokenRefreshHandler(
            sl<PushTokenPort>(),
            sl<RegisterPushTokenUseCase>(),
          ),
        );
      }

      // ===========================================================================
      // ROUTING (Firebase-dependent - uses NotificationMessageHandler)
      // ===========================================================================

      if (!sl.isRegistered<NotificationRouter>()) {
        sl.registerLazySingleton(
          () => NotificationRouter(navigationService: NavigationService.I),
        );
      }

      if (!sl.isRegistered<NotificationClickHandler>()) {
        sl.registerLazySingleton(
          () => NotificationClickHandler(
            sl<NotificationMessageHandler>(),
            sl<NotificationRouter>(),
          ),
        );
      }
    } // End of Firebase-enabled block

    // ===========================================================================
    // USER PREFERENCES
    // ===========================================================================

    // Preferences Local DataSource
    if (!sl.isRegistered<NotificationPreferencesLocalDataSource>()) {
      sl.registerLazySingleton<NotificationPreferencesLocalDataSource>(
        () => NotificationPreferencesLocalDataSourceImpl(
          sharedPreferences: sl<SharedPreferences>(),
        ),
      );
    }

    // Preferences Repository
    if (!sl.isRegistered<NotificationPreferencesRepository>()) {
      sl.registerLazySingleton<NotificationPreferencesRepository>(
        () => NotificationPreferencesRepositoryImpl(
          localDataSource: sl<NotificationPreferencesLocalDataSource>(),
        ),
      );
    }

    // Preferences Use Cases
    if (!sl.isRegistered<GetNotificationPreferencesUseCase>()) {
      sl.registerLazySingleton(() => GetNotificationPreferencesUseCase(sl()));
    }
    if (!sl.isRegistered<SaveNotificationPreferencesUseCase>()) {
      sl.registerLazySingleton(() => SaveNotificationPreferencesUseCase(sl()));
    }

    // ===========================================================================
    // REVERB (WebSocket)
    // ===========================================================================

    if (!sl.isRegistered<ReverbClient>()) {
      sl.registerLazySingleton(
        () => ReverbClient(
          () async {
            final authLocalDataSource = sl<AuthLocalDataSource>();
            final token = await authLocalDataSource.getToken();
            return token?.accessToken;
          },
        ),
      );
    }

    if (!sl.isRegistered<ReverbSubscriptionManager>()) {
      sl.registerLazySingleton(
        () => ReverbSubscriptionManager(
          sl<ReverbClient>(),
        ),
      );
    }

    if (!sl.isRegistered<ReverbChannelService>()) {
      sl.registerLazySingleton(
        () => ReverbChannelService(sl<ReverbClient>()),
      );
    }

    if (!sl.isRegistered<ReverbConnectionManager>()) {
      sl.registerLazySingleton(
        () => ReverbConnectionManager(
          sl<ReverbClient>(),
          sl<Connectivity>(),
          sl<AuthRepository>(),
        ),
      );
    }
  }
}
