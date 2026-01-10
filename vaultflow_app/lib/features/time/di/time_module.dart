import 'package:dio/dio.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/core/network/connectivity/connectivity_adapter.dart';
import 'package:vaultflow_app/features/time/data/datasources/time_remote_datasource.dart';
import 'package:vaultflow_app/features/time/data/repositories/time_repository_impl.dart';
import 'package:vaultflow_app/features/time/domain/repositories/time_repository.dart';
import 'package:vaultflow_app/features/time/data/interceptors/mock_time_interceptor.dart';
import 'package:shared_preferences/shared_preferences.dart';

class TimeModule extends FeatureModule {
  @override
  String get id => 'time';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // DataSources
    if (!sl.isRegistered<TimeRemoteDataSource>()) {
      sl.registerLazySingleton<TimeRemoteDataSource>(
        () => TimeRemoteDataSourceImpl(dio: sl<Dio>()),
      );
    }

    // Repositories
    if (!sl.isRegistered<TimeRepository>()) {
      sl.registerLazySingleton<TimeRepository>(
        () => TimeRepositoryImpl(
          remoteDataSource: sl<TimeRemoteDataSource>(),
          connectivity: sl<ConnectivityAdapter>(),
          prefs: sl<SharedPreferences>(),
        ),
      );
      // Interceptors
      if (!sl.isRegistered<MockTimeInterceptor>()) {
        sl.registerLazySingleton(
          () => MockTimeInterceptor(sl<SharedPreferences>()),
        );
      }
    }
  }
}

