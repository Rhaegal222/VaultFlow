import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/activities/data/datasources/activities_remote_datasource.dart';
import 'package:vaultflow_app/features/activities/data/datasources/activities_remote_datasource_impl.dart';
import 'package:vaultflow_app/features/activities/data/repositories/activities_repository_impl.dart';
import 'package:vaultflow_app/features/activities/domain/repositories/activities_repository.dart';
import 'package:vaultflow_app/features/activities/domain/usecases/get_activities_bootstrap_usecase.dart';
import 'package:vaultflow_app/features/activities/domain/usecases/get_activities_usecase.dart';
import 'package:vaultflow_app/features/activities/domain/usecases/get_activity_by_id_usecase.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_bootstrap/activities_bootstrap_cubit.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_cubit.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activity_detail/activity_detail_cubit.dart';

class ActivitiesModule extends FeatureModule {
  @override
  String get id => 'activities';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Data Sources
    sl.registerLazySingleton<ActivitiesRemoteDataSource>(
      () => ActivitiesRemoteDataSourceImpl(dio: sl()),
    );

    // Repositories
    sl.registerLazySingleton<ActivitiesRepository>(
      () => ActivitiesRepositoryImpl(remoteDataSource: sl()),
    );

    // Use Cases
    sl.registerLazySingleton(() => GetActivitiesUseCase(sl()));
    sl.registerLazySingleton(() => GetActivityByIdUseCase(sl()));
    sl.registerLazySingleton(() => GetActivitiesBootstrapUseCase(sl()));

    // Cubits
    sl.registerFactory(() => ActivitiesCubit(getActivitiesUseCase: sl()));
    sl.registerFactory(
        () => ActivitiesBootstrapCubit(getBootstrapUseCase: sl()));
    sl.registerFactory(() => ActivityDetailCubit(getActivityByIdUseCase: sl()));
  }
}

