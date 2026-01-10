// lib/core/network/di/network_module.dart

import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/core/network/connectivity/connectivity_adapter.dart';
import 'package:vaultflow_app/core/network/data/datasources/connectivity_datasource.dart';
import 'package:vaultflow_app/core/network/data/repositories/connectivity_repository_impl.dart';
import 'package:vaultflow_app/core/network/domain/repositories/connectivity_repository.dart';

class NetworkModule extends FeatureModule {
  @override
  String get id => 'network';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Infrastructure - ConnectivityAdapter
    sl.registerLazySingleton<ConnectivityAdapter>(
      () => ConnectivityAdapter(),
    );

    // DataSources
    sl.registerLazySingleton<ConnectivityDataSource>(
      () => ConnectivityDataSourceImpl(
        adapter: sl<ConnectivityAdapter>(),
      ),
    );

    // Repositories
    sl.registerLazySingleton<ConnectivityRepository>(
      () => ConnectivityRepositoryImpl(
        dataSource: sl<ConnectivityDataSource>(),
      ),
    );
  }
}

