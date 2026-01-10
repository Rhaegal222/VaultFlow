import 'package:dio/dio.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:kmsmobile/app/data/database/app_database.dart';
import 'package:kmsmobile/core/db/core/migration_metadata.dart';
import 'package:kmsmobile/core/module/feature_module.dart';
import 'package:kmsmobile/core/network/connectivity/connectivity_adapter.dart';
import 'package:kmsmobile/features/time/data/datasources/time_remote_datasource.dart';
import 'package:kmsmobile/features/time/data/repositories/time_repository_impl.dart';
import 'package:kmsmobile/features/time/domain/repositories/time_repository.dart';
import 'package:kmsmobile/features/time/data/interceptors/mock_time_interceptor.dart';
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
