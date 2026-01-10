import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/cubit/database_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/cubit/location_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_logs/cubit/log_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_detail_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_notifications/cubit/notification_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_datetime_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_display_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_inputs_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_layout_actions_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_loaders_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_selection_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_datetime_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_display_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_inputs_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_layout_actions_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_loaders_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_selection_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/cubit/debug_access_cubit.dart';

import 'package:vaultflow_app/features/debug/domain/usecases/get_database_tables.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_table_data.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/clear_database_table.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_database_header_counts.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/clear_synced_data.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/reset_database.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/execute_sql_query.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/watch_location_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/refresh_location_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/send_debug_position.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_logs_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/clear_all_logs.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_workers_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/refresh_workers_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/force_run_worker.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/cancel_worker.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/cancel_all_workers.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_worker_logs.dart';

import 'package:vaultflow_app/features/debug/domain/repositories/database_debug_repository.dart';
import 'package:vaultflow_app/features/debug/data/repositories/database_debug_repository_impl.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/location_debug_repository.dart';
import 'package:vaultflow_app/features/debug/data/repositories/location_debug_repository_impl.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/worker_debug_repository.dart';
import 'package:vaultflow_app/features/debug/data/repositories/worker_debug_repository_impl.dart';

import 'package:vaultflow_app/features/debug/data/datasources/database_debug_local_data_source.dart';
import 'package:vaultflow_app/features/debug/data/datasources/location_debug_local_data_source.dart';
import 'package:vaultflow_app/features/debug/data/datasources/location_debug_remote_data_source.dart';
import 'package:vaultflow_app/features/debug/data/datasources/worker_debug_local_data_source.dart';
import 'package:vaultflow_app/features/debug/data/datasources/foreground_service_debug_datasource.dart';

class DebugModule extends FeatureModule {
  @override
  String get id => 'debug';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Cubits - Database Debug
    sl.registerFactory(() => DatabaseDebugCubit(
          getDatabaseTables: sl(),
          getTableData: sl(),
          clearDatabaseTable: sl(),
          getDatabaseHeaderCounts: sl(),
          clearSyncedDataUseCase: sl(),
          resetDatabaseUseCase: sl(),
          executeSqlQuery: sl(),
        ));

    // Cubits - Location Debug
    sl.registerFactory(() => LocationDebugCubit(
          watchLocationDebugInfo: sl(),
          refreshLocationDebugInfo: sl(),
          sendDebugPosition: sl(),
        ));

    // Cubits - Logs Debug
    sl.registerFactory(() => LogDebugCubit(
          getLogs: sl(),
          clearLogs: sl(),
        ));

    // Cubits - Worker Debug
    sl.registerFactory(() => WorkerDebugCubit(
          getWorkersDebugInfo: sl(),
          refreshWorkersDebugInfo: sl(),
          forceRunWorker: sl(),
          cancelWorkerUseCase: sl(),
          cancelAllWorkersUseCase: sl(),
          foregroundServiceDebugDataSource: sl(),
        ));

    sl.registerFactory(() => WorkerDetailCubit(
          getWorkersDebugInfo: sl(),
          getWorkerLogs: sl(),
        ));

    // Cubits - Notification Debug
    sl.registerFactory(() => NotificationDebugCubit(sl()));

    // Cubits - Debug Access (Singleton for app lifecycle)
    sl.registerLazySingleton(() => DebugAccessCubit());

    // Cubits - UI Debug (New - preferred)
    sl.registerFactory(() => UiDatetimeCubit());
    sl.registerFactory(() => UiDisplayCubit());
    sl.registerFactory(() => UiInputsCubit());
    sl.registerFactory(() => UiLayoutActionsCubit());
    sl.registerFactory(() => UiLoadersCubit());
    sl.registerFactory(() => UiSelectionCubit());

    // Cubits - UI Debug (Legacy - to be deprecated)
    sl.registerFactory(() => DebugUiDatetimeCubit());
    sl.registerFactory(() => DebugUiDisplayCubit());
    sl.registerFactory(() => DebugUiInputsCubit());
    sl.registerFactory(() => DebugUiLayoutActionsCubit());
    sl.registerFactory(() => DebugUiLoadersCubit());
    sl.registerFactory(() => DebugUiSelectionCubit());

    // Use Cases - Database
    sl.registerLazySingleton(() => GetDatabaseTables(sl()));
    sl.registerLazySingleton(() => GetTableData(sl()));
    sl.registerLazySingleton(() => ClearDatabaseTable(sl()));
    sl.registerLazySingleton(() => GetDatabaseHeaderCounts(sl()));
    sl.registerLazySingleton(() => ClearSyncedData(sl()));
    sl.registerLazySingleton(() => ResetDatabase(sl()));
    sl.registerLazySingleton(() => ExecuteSqlQuery(sl()));

    // Use Cases - Location
    sl.registerLazySingleton(() => WatchLocationDebugInfo(sl()));
    sl.registerLazySingleton(() => RefreshLocationDebugInfo(sl()));
    sl.registerLazySingleton(() => SendDebugPosition(sl()));

    // Use Cases - Logs
    sl.registerLazySingleton(() => GetLogsDebugInfo(sl()));
    sl.registerLazySingleton(() => ClearAllLogs(sl()));

    // Use Cases - Worker
    sl.registerLazySingleton(() => GetWorkersDebugInfo(sl()));
    sl.registerLazySingleton(() => RefreshWorkersDebugInfo(sl()));
    sl.registerLazySingleton(() => ForceRunWorker(sl()));
    sl.registerLazySingleton(() => CancelWorker(sl()));
    sl.registerLazySingleton(() => CancelAllWorkers(sl()));
    sl.registerLazySingleton(() => GetWorkerLogs(sl()));

    // Repositories
    sl.registerLazySingleton<DatabaseDebugRepository>(
      () => DatabaseDebugRepositoryImpl(
        localDataSource: sl(),
        timestampDao: sl(),
      ),
    );
    sl.registerLazySingleton<LocationDebugRepository>(
      () => LocationDebugRepositoryImpl(
        localDataSource: sl(),
        remoteDataSource: sl(),
      ),
    );

    sl.registerLazySingleton<WorkerDebugRepository>(
      () => WorkerDebugRepositoryImpl(localDataSource: sl()),
    );

    // Data Sources
    sl.registerLazySingleton<DatabaseDebugLocalDataSource>(
      () => DatabaseDebugLocalDataSourceImpl(appDatabase: sl()),
    );
    sl.registerLazySingleton<LocationDebugLocalDataSource>(
      // Re-registering with new dependencies
      () => LocationDebugLocalDataSourceImpl(
        timestampLocalDataSource: sl(),
        locationRepository: sl(),
      ),
    );
    sl.registerLazySingleton<LocationDebugRemoteDataSource>(
      () => LocationDebugRemoteDataSourceImpl(repository: sl()),
    );

    sl.registerLazySingleton<WorkerDebugLocalDataSource>(
      () => WorkerDebugLocalDataSourceImpl(
        repository: sl(),
        taskStorage: sl(),
      ),
    );

    sl.registerLazySingleton<ForegroundServiceDebugDataSource>(
      () => ForegroundServiceDebugDataSourceImpl(
        foregroundService: sl(),
        taskStorage: sl(),
      ),
    );
  }
}

