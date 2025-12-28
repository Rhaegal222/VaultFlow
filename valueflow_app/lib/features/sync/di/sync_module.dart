import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow/app/database/app_database.dart';
import 'package:vaultflow/core/db/core/migration_metadata.dart';
import 'package:vaultflow/core/module/feature_module.dart';
import 'package:vaultflow/features/sync/data/datasources/file_vault_datasource.dart';
import 'package:vaultflow/features/sync/data/datasources/sync_remote_datasource.dart';
import 'package:vaultflow/features/sync/data/repositories/sync_repository_impl.dart';
import 'package:vaultflow/features/sync/domain/repositories/sync_repository.dart';
import 'package:vaultflow/features/sync/presentation/cubit/sync_cubit.dart';
import 'package:vaultflow/core/logging/domain/usecases/log_message_usecase.dart';

class SyncModule extends FeatureModule {
  @override
  String get id => 'sync';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [
        // TODO: Add sync routes if any pages are needed
      ];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase? db) async {
    // DataSources
    sl.registerLazySingleton<SyncRemoteDataSource>(
      () => SyncRemoteDataSourceImpl(
        dio: sl(),
        logger: sl<LogMessageUseCase>(),
      ),
    );
    sl.registerLazySingleton<FileVaultDataSource>(
      () => FileVaultDataSourceImpl(),
    );

    // Repository
    sl.registerLazySingleton<SyncRepository>(
      () => SyncRepositoryImpl(
        remoteDataSource: sl(),
        fileVaultDataSource: sl(),
        db: db,
      ),
    );

    // Cubits
    sl.registerFactory(() => SyncCubit(
          repository: sl(),
        ));
  }
}
