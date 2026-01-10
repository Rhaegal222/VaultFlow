// lib/features/system_health/di/system_health_module.dart

import 'package:dio/dio.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/system_health/data/datasources/system_check_datasource.dart';
import 'package:vaultflow_app/features/system_health/data/repositories/system_health_repository_impl.dart';
import 'package:vaultflow_app/features/system_health/data/services/check_policy_service.dart';
import 'package:vaultflow_app/features/time/domain/repositories/time_repository.dart';
import 'package:vaultflow_app/features/system_health/domain/repositories/system_health_repository.dart';
import 'package:vaultflow_app/features/system_health/domain/usecases/check_system_health_usecase.dart';
import 'package:vaultflow_app/features/system_health/domain/usecases/run_single_check_usecase.dart';
import 'package:vaultflow_app/core/monitoring/core/event_bridge.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_bus.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:shared_preferences/shared_preferences.dart';

class SystemHealthModule extends FeatureModule {
  @override
  String get id => 'system_health';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // DataSources
    if (!sl.isRegistered<SystemCheckDataSource>()) {
      sl.registerLazySingleton<SystemCheckDataSource>(
        () => SystemCheckDataSourceImpl(
          connectivityRepository: sl(),
          dio: sl<Dio>(),
          locationRepository: sl<LocationRepository>(),
          timeRepository: sl<TimeRepository>(),
          sharedPreferences: sl<SharedPreferences>(),
        ),
      );
    }

    // Services
    if (!sl.isRegistered<CheckPolicyService>()) {
      sl.registerLazySingleton(
        () => CheckPolicyService(
          authRepository: sl<AuthRepository>(),
        ),
      );
    }

    // Repositories
    if (!sl.isRegistered<SystemHealthRepository>()) {
      sl.registerLazySingleton<SystemHealthRepository>(
        () => SystemHealthRepositoryImpl(
          dataSource: sl<SystemCheckDataSource>(),
          policyService: sl<CheckPolicyService>(),
        ),
      );
    }

    // UseCases
    sl.registerLazySingleton(
      () => CheckSystemHealthUseCase(sl<SystemHealthRepository>()),
    );

    sl.registerLazySingleton(
      () => RunSingleCheckUseCase(sl<SystemHealthRepository>()),
    );

    // Cubits
    sl.registerLazySingleton(
      () => SystemHealthCubit(
        checkSystemHealthUseCase: sl<CheckSystemHealthUseCase>(),
        runSingleCheckUseCase: sl<RunSingleCheckUseCase>(),
        sharedPreferences: sl<SharedPreferences>(),
      ),
    );

    // EventBridge (Bridge between Monitoring and System Health)
    if (!sl.isRegistered<EventBridge>()) {
      sl.registerLazySingleton<EventBridge>(
        () => EventBridge(
          sl<ObserverBus>(),
          checkFn: () async {
            final result = await sl<CheckSystemHealthUseCase>().call();
            return result.fold(
              (l) => SystemCheckSummary(
                  hasCriticalIssues: true, firstCriticalIssue: l.toString()),
              (r) => SystemCheckSummary(
                  hasCriticalIssues: !r.isHealthy,
                  firstCriticalIssue: r.criticalIssueCode),
            );
          },
          setIssue: (issue) {
            // TODO: Update some state if needed, e.g. SystemHealthCubit
          },
        ),
      );
    }
  }
}

