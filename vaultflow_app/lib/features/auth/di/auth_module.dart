import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/core/notifications/push/register_push_token_usecase.dart';
import 'package:vaultflow_app/features/auth/auth_config.dart';
import 'package:vaultflow_app/features/time/data/interceptors/mock_time_interceptor.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_local_datasource.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_remote_datasource.dart';
import 'package:vaultflow_app/features/auth/data/interceptors/auth_interceptor.dart';
import 'package:vaultflow_app/features/auth/data/interceptors/token_refresh_interceptor.dart';
import 'package:vaultflow_app/features/auth/data/repositories/auth_repository_impl.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/check_auth_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/check_permission_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/forgot_password_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/get_current_user_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/login_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/logout_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/refresh_token_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/reset_password_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/verify_2fa_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/resend_2fa_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/verify_reset_code_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/get_last_email_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/save_last_email_usecase.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/auth_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/login_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/two_factor_verify_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/desktop_login_usecase.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/desktop_authorization_usecase.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/desktop_login_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/desktop_authorization_cubit.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/device_info_service.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_connection_manager.dart';

class AuthModule extends FeatureModule {
  @override
  String get id => 'auth';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Config
    sl.registerLazySingleton(() => AuthConfig.defaultConfig());

    // Data Sources
    sl.registerLazySingleton<AuthLocalDataSource>(
      () => AuthLocalDataSourceImpl(secureStorage: sl()),
    );

    sl.registerLazySingleton<AuthRemoteDataSource>(
      () => AuthRemoteDataSourceImpl(
        dio: sl(),
        logger: sl<LogMessageUseCase>(),
      ),
    );

    // Interceptors
    sl.registerLazySingleton(() => AuthInterceptor(localDataSource: sl()));

    sl.registerLazySingleton(() => TokenRefreshInterceptor(
          localDataSource: sl(),
          baseUrl: AppConfig.apiUrl,
          logger: sl<LogMessageUseCase>(),
          mockTimeInterceptor: sl<MockTimeInterceptor>(),
          onSessionExpired: () {
            // Trigger logout on session expiry
            // Use lazy resolution to avoid circular dependency
            sl<AuthRepository>().logout(localOnly: true);
          },
        ));

    // Repositories
    sl.registerLazySingleton<AuthRepository>(
      () => AuthRepositoryImpl(
        remoteDataSource: sl(),
        localDataSource: sl(),
        config: sl(),
        logger: sl<LogMessageUseCase>(),
        db: db,
        sharedPreferences: sl(),
        notificationPort: sl<NotificationPort>(),
      ),
    );

    // UseCases
    sl.registerLazySingleton(() => LoginUseCase(sl()));
    sl.registerLazySingleton(
        () => LogoutUseCase(sl(), sl<DeviceInfoService>()));
    sl.registerLazySingleton(() => GetCurrentUserUseCase(sl()));
    sl.registerLazySingleton(() => CheckAuthUseCase(sl()));
    sl.registerLazySingleton(() => RefreshTokenUseCase(sl()));
    sl.registerLazySingleton(() => CheckPermissionUseCase(sl()));

    // New UseCases - 2FA & Password Recovery
    sl.registerLazySingleton(() => Verify2FAUseCase(sl()));
    sl.registerLazySingleton(() => Resend2FAUseCase(sl()));
    sl.registerLazySingleton(() => ForgotPasswordUseCase(sl()));
    sl.registerLazySingleton(() => VerifyResetCodeUseCase(sl()));
    sl.registerLazySingleton(() => ResetPasswordUseCase(sl()));

    // Persistence UseCases
    sl.registerLazySingleton(() => GetLastEmailUseCase(sl()));
    sl.registerLazySingleton(() => SaveLastEmailUseCase(sl()));

    // Cubits
    sl.registerFactory(() => AuthCubit(
          checkAuthUseCase: sl(),
          logoutUseCase: sl(),
          authRepository: sl(),
          reverbManager: sl<ReverbConnectionManager>(),
        ));

    sl.registerFactory(() => LoginCubit(
          loginUseCase: sl(),
          getLastEmailUseCase: sl(),
          saveLastEmailUseCase: sl(),
          deviceInfoService: sl(),
        ));

    sl.registerFactory(() => ForgotPasswordCubit(
          forgotPasswordUseCase: sl(),
          resetPasswordUseCase: sl(),
          verifyResetCodeUseCase: sl(),
          getLastEmailUseCase: sl(),
        ));

    sl.registerFactory(() => TwoFactorVerifyCubit(
          verify2FAUseCase: sl(),
          resend2FAUseCase: sl(),
        ));

    // Desktop Login
    sl.registerLazySingleton(() => DesktopLoginUseCase(sl()));
    sl.registerFactory(() => DesktopLoginCubit(desktopLoginUseCase: sl()));

    // Desktop Authorization
    sl.registerLazySingleton(() => DesktopAuthorizationUseCase(sl()));
    sl.registerFactory(
        () => DesktopAuthorizationCubit(desktopAuthorizationUseCase: sl()));

    sl.registerLazySingleton(() => UserProfileCubit(
          getCurrentUserUseCase: sl(),
          authRepository: sl(),
          scheduleWeeklyShiftRemindersUseCase: sl(),
          logger: sl<LogMessageUseCase>(),
          registerPushTokenUseCase: sl.isRegistered<RegisterPushTokenUseCase>()
              ? sl<RegisterPushTokenUseCase>()
              : null,
        ));
  }
}

