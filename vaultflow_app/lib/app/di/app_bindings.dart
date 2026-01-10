import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/db_config.dart';
import 'package:vaultflow_app/core/infrastructure/battery_optimization_service.dart';
import 'package:vaultflow_app/features/auth/data/interceptors/auth_interceptor.dart';
import 'package:vaultflow_app/features/auth/data/interceptors/token_refresh_interceptor.dart';
import 'package:vaultflow_app/core/network/interceptors/tracing_interceptor.dart';
import 'package:vaultflow_app/core/network/interceptors/retry_interceptor.dart';
import 'package:vaultflow_app/core/network/interceptors/circuit_breaker_interceptor.dart';
import 'package:vaultflow_app/core/network/interceptors/error_mapping_interceptor.dart';
import 'package:vaultflow_app/core/network/interceptors/sanitized_logging_interceptor.dart';
import 'package:vaultflow_app/features/time/data/interceptors/mock_time_interceptor.dart';
import 'package:vaultflow_app/features/timestamp/data/tasks/location_background_task.dart';
import 'package:vaultflow_app/features/timestamp/data/tasks/timestamp_sync_background_task.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';

/// Initializes App-specific bindings (Database, Network, Feature Tasks).
Future<void> initAppBindings(GetIt sl) async {
  // ===========================================================================
  // CORE - DATABASE
  // ===========================================================================
  await _initDatabase(sl);

  // ===========================================================================
  // NETWORK (Dio)
  // ===========================================================================
  if (!sl.isRegistered<Dio>()) {
    sl.registerLazySingleton<Dio>(() {
      // Use AppConfig.normalizedApiUrl to ensure correct base URL with /api/mobile and trailing slash
      final normalizedBase = AppConfig.normalizedApiUrl;

      debugPrint('🔧 [Dio] Initializing with Base URL: $normalizedBase');

      final dio = Dio(BaseOptions(
        baseUrl: normalizedBase,
        connectTimeout: AppConfig.httpTimeout,
        receiveTimeout: AppConfig.httpTimeout,
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      ));

      // Add Mock Time Interceptor (Development/Testing)
      // Add Mock Time Interceptor (Development/Testing)
      dio.interceptors.add(sl<MockTimeInterceptor>());

      // Add Tracing Interceptor FIRST to ensure X-Trace-Id is present
      dio.interceptors.add(TracingInterceptor());

      // Add Auth Interceptor to attach token
      dio.interceptors.add(sl<AuthInterceptor>());

      // Add Token Refresh Interceptor
      dio.interceptors.add(sl<TokenRefreshInterceptor>());

      // Add Circuit Breaker Interceptor (Blocks calls if threshold exceeded)
      dio.interceptors.add(CircuitBreakerInterceptor());

      // Add Server Unreachable Interceptor (Global Error Handling)
      // DEPRECATED: Replaced by CircuitBreakerInterceptor in Protocol V3
      // dio.interceptors.add(ServerUnreachableInterceptor());

      // Add Retry Interceptor (Handles retries before errors reach UI layer)
      dio.interceptors.add(RetryInterceptor(dio: dio));

      // Add Sanitized Logging Interceptor for success responses
      dio.interceptors.add(SanitizedLoggingInterceptor(
        logger: sl<LogMessageUseCase>(),
      ));

      // Add Error Mapping Interceptor (Converts DioException to Domain Exception)
      // IMPORTANT: This interceptor logs HTTP errors BEFORE throwing BusinessRuleException
      // because throw breaks the interceptor chain
      dio.interceptors.add(ErrorMappingInterceptor(
        logger: sl<LogMessageUseCase>(),
      ));

      return dio;
    });
  }

  // ===========================================================================
  // BACKGROUND TASKS - FEATURE SPECIFIC
  // ===========================================================================

  // Note: Location services (LocationRepository, use cases) are now registered in LocationModule
  // Note: Timestamp services are registered in TimestampModule

  // Tasks - These are background task definitions that coordinate between features
  sl.registerFactory(() => TimestampSyncBackgroundTask(
        timestampRepository: sl(),
        logger: sl<LogMessageUseCase>(),
      ));

  sl.registerFactory(() => LocationBackgroundTask(
        getCurrentPositionUseCase: sl(),
        timestampRepository: sl(),
        logger: sl<LogMessageUseCase>(),
      ));

  // ===========================================================================
  // PLATFORM SERVICES
  // ===========================================================================
  sl.registerLazySingleton(() => BatteryOptimizationService());
}

/// Helper function to initialize and register AppDatabase.
Future<void> _initDatabase(GetIt sl) async {
  final config = DatabaseConfig.production();
  final database = await AppDatabase.create(config);
  sl.registerLazySingleton<AppDatabase>(() => database);
  debugPrint('🗄️ [DB] Database initialized: ${config.fileName}');
}

