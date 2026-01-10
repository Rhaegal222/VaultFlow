import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/location/domain/usecases/check_location_permission_usecase.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/core/location/data/datasources/location_datasource.dart';
import 'package:vaultflow_app/core/location/data/repositories/location_repository_impl.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';
import 'package:vaultflow_app/core/location/domain/usecases/get_current_position_usecase.dart';
import 'package:vaultflow_app/core/location/domain/usecases/listen_location_updates_usecase.dart';

class LocationModule extends FeatureModule {
  @override
  String get id => 'location';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Data Sources
    sl.registerLazySingleton<LocationDataSource>(
      () => LocationDataSourceImpl(),
    );

    // Repositories
    sl.registerLazySingleton<LocationRepository>(
      () => LocationRepositoryImpl(dataSource: sl()),
    );

    // Use Cases
    sl.registerLazySingleton(() => GetCurrentPositionUseCase(sl()));
    sl.registerLazySingleton(() => ListenLocationUpdatesUseCase(sl()));
    sl.registerLazySingleton(() => CheckLocationPermissionUseCase(sl()));
  }
}

