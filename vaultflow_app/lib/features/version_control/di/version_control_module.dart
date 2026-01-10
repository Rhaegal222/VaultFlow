import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/version_control/data/datasources/version_control_remote_datasource.dart';
import 'package:vaultflow_app/features/version_control/data/repositories/version_control_repository_impl.dart';
import 'package:vaultflow_app/features/version_control/domain/repositories/version_control_repository.dart';
import 'package:vaultflow_app/features/version_control/domain/usecases/check_app_version_use_case.dart';
import 'package:vaultflow_app/features/version_control/domain/usecases/update_app_version_use_case.dart';
import 'package:vaultflow_app/features/version_control/presentation/cubit/version_control_cubit.dart';
import 'package:dio/dio.dart';

class VersionControlModule extends FeatureModule {
  @override
  String get id => 'version_control';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // DataSources
    sl.registerLazySingleton<VersionControlRemoteDataSource>(
      () => VersionControlRemoteDataSourceImpl(
        dio: sl<Dio>(),
      ),
    );

    // Repositories
    sl.registerLazySingleton<VersionControlRepository>(
      () => VersionControlRepositoryImpl(
        remoteDataSource: sl<VersionControlRemoteDataSource>(),
      ),
    );

    // UseCases
    sl.registerLazySingleton<CheckAppVersionUseCase>(
      () => CheckAppVersionUseCase(
        sl<VersionControlRepository>(),
      ),
    );

    sl.registerLazySingleton<UpdateAppVersionUseCase>(
      () => UpdateAppVersionUseCase(
        sl<VersionControlRepository>(),
      ),
    );

    // Cubit (singleton to persist state)
    sl.registerLazySingleton<VersionControlCubit>(
      () => VersionControlCubit(),
    );
  }
}

