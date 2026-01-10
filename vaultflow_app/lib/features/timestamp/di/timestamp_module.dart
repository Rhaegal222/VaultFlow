import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/position_remote_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/position_remote_datasource_impl.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_local_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_local_datasource_impl.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_remote_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_remote_datasource_impl.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/timestamp_db_module.dart';
import 'package:vaultflow_app/features/timestamp/data/repositories/timestamp_repository_impl.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/get_offline_status.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/get_timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/save_justification.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/start_timestamp.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/stop_timestamp.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/sync_pending_timestamps.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/schedule_shift_reminders_usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/cancel_pending_shift_reminders_usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/cancel_all_shift_reminders_usecase.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/notifiers/button_style_notifier.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/check_early_exit_usecase.dart';

import 'package:vaultflow_app/features/timestamp/domain/usecases/schedule_weekly_shift_reminders_usecase.dart';

import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';

class TimestampModule extends FeatureModule {
  @override
  String get id => 'timestamp';

  @override
  List<MigrationMetadata> get migrations => timestampMigrations;

  @override
  List<RouteBase> get routes => []; // Routes will be moved later if needed

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // DAO Registration (Delegated to Module)
    // Note: AppDatabase still holds the table definitions, but DAO is created here
    sl.registerLazySingleton<TimestampDao>(() => TimestampDaoImpl(db));

    // Data Sources
    sl.registerLazySingleton<TimestampRemoteDataSource>(
      () => TimestampRemoteDataSourceImpl(dio: sl()),
    );
    sl.registerLazySingleton<TimestampLocalDataSource>(
      () => TimestampLocalDataSourceImpl(dao: sl()),
    );
    sl.registerLazySingleton<PositionRemoteDataSource>(
      () => PositionRemoteDataSourceImpl(
        dio: sl(),
        logger: sl<LogMessageUseCase>(),
      ),
    );

    // Repository
    sl.registerLazySingleton<TimestampRepository>(
      () => TimestampRepositoryImpl(
        remoteDataSource: sl(),
        positionRemoteDataSource: sl(),
        localDataSource: sl(),
        connectivity: sl(),
        authRepository: sl(),
        logger: sl<LogMessageUseCase>(),
      ),
    );

    // Use Cases
    sl.registerLazySingleton(() => GetTimestampState(sl()));
    sl.registerLazySingleton(() => StartTimestamp(sl()));
    sl.registerLazySingleton(() => StopTimestamp(sl()));
    sl.registerLazySingleton(() => SaveJustification(sl()));
    sl.registerLazySingleton(() => GetOfflineStatus(sl()));
    sl.registerLazySingleton(() => SyncPendingTimestamps(sl()));
    sl.registerLazySingleton(() => CheckEarlyExitUseCase(sl()));

    // Notification Use Cases
    sl.registerLazySingleton(() =>
        ScheduleShiftRemindersUseCase(sl(), sl(), sl<TimestampRepository>()));

    sl.registerLazySingleton(
        () => CancelPendingShiftRemindersUseCase(sl(), sl()));
    sl.registerLazySingleton(() => CancelAllShiftRemindersUseCase(sl()));
    sl.registerLazySingleton(
        () => ScheduleWeeklyShiftRemindersUseCase(sl(), sl(), sl(), sl()));

    // Cubits
    sl.registerFactory(
      () => TimestampCubit(
        getTimestampState: sl(),
        startTimestampUseCase: sl(),
        stopTimestampUseCase: sl(),
        saveJustificationUseCase: sl(),
        getOfflineStatusUseCase: sl(),
        syncPendingTimestampsUseCase: sl(),
        getCurrentPositionUseCase: sl(),
        cancelPendingShiftRemindersUseCase: sl(),
        backgroundTaskRepository: sl(),
        notificationPort: sl(),
        checkEarlyExitUseCase: sl(),
        foregroundService: sl(),
        logger: sl(),
        checkLocationPermissionUseCase: sl(),
      ),
    );

    // Notifiers
    sl.registerFactory(() => ButtonStyleNotifier());
  }
}

