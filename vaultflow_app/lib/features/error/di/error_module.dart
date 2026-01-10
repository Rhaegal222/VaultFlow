import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/connection_error_cubit.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/location_error_cubit.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/server_unreachable_error_cubit.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/time_error_cubit.dart';
import 'package:vaultflow_app/features/error/domain/repositories/error_repository.dart';
import 'package:vaultflow_app/features/error/data/repositories/error_repository_impl.dart';
import 'package:vaultflow_app/features/error/domain/usecases/open_date_time_settings.dart';
import 'package:vaultflow_app/features/error/domain/usecases/open_location_settings.dart';
import 'package:vaultflow_app/features/error/domain/usecases/open_network_settings.dart';
import 'package:vaultflow_app/features/error/domain/usecases/request_location_permissions.dart';
import 'package:vaultflow_app/features/error/domain/usecases/retry_system_checks.dart';

class ErrorModule extends FeatureModule {
  @override
  String get id => 'error';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Cubits
    sl.registerFactory(
      () => ConnectionErrorCubit(
        retrySystemChecks: sl(),
        openNetworkSettings: sl(),
      ),
    );
    sl.registerFactory(
      () => LocationErrorCubit(
        retrySystemChecks: sl(),
        openLocationSettings: sl(),
        requestLocationPermissions: sl(),
      ),
    );
    sl.registerFactory(
      () => ServerUnreachableErrorCubit(
        retrySystemChecks: sl(),
      ),
    );
    sl.registerFactory(
      () => TimeErrorCubit(
        retrySystemChecks: sl(),
        openDateTimeSettings: sl(),
      ),
    );

    // Use Cases
    sl.registerLazySingleton(() => RetrySystemChecks(sl()));
    sl.registerLazySingleton(() => OpenNetworkSettings(sl()));
    sl.registerLazySingleton(() => OpenLocationSettings(sl()));
    sl.registerLazySingleton(() => OpenDateTimeSettings(sl()));
    sl.registerLazySingleton(() => RequestLocationPermissions(sl()));

    // Repository
    sl.registerLazySingleton<ErrorRepository>(
      () => ErrorRepositoryImpl(
        systemHealthCubit: sl(),
        systemSettingsService: sl(),
        locationRepository: sl(),
      ),
    );
  }
}

