import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/logging/data/local/daos/log_dao.dart';
import 'package:vaultflow_app/core/logging/data/local/database/logging_db_module.dart';
import 'package:vaultflow_app/core/logging/data/repositories/log_repository_impl.dart';
import 'package:vaultflow_app/core/logging/data/utils/log_buffer.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/export_logs_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/prune_logs_usecase.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_console_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_file_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_remote_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/worker_log_database_datasource.dart';
import 'package:vaultflow_app/core/logging/data/repositories/log_routing_repository_impl.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_routing_repository.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/flush_logs_usecase.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';

class LoggingModule extends FeatureModule {
  @override
  String get id => 'logging';

  @override
  List<MigrationMetadata> get migrations => loggingMigrations;

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // 1. Register Data Sources
    if (!sl.isRegistered<LogConsoleDataSource>()) {
      sl.registerLazySingleton(() => LogConsoleDataSource());
    }
    if (!sl.isRegistered<LogFileDataSource>()) {
      sl.registerLazySingleton(() => LogFileDataSource());
    }
    if (!sl.isRegistered<LogRemoteDataSource>()) {
      sl.registerLazySingleton(() => LogRemoteDataSource());
    }
    if (!sl.isRegistered<WorkerLogService>()) {
      sl.registerLazySingleton<WorkerLogService>(
          () => WorkerLogDatabaseDataSource(sl<LogDao>()));
    }

    // 2. Register Routing Repository
    if (!sl.isRegistered<LogRoutingRepository>()) {
      sl.registerLazySingleton<LogRoutingRepository>(
          () => LogRoutingRepositoryImpl());
    }

    // 3. Register LogDao (requires AppDatabase)
    if (!sl.isRegistered<LogDao>()) {
      sl.registerLazySingleton<LogDao>(() => LogDao(db));
    }

    // 4. Register LogRepository (creates its own LogBuffer to avoid circular dependency)
    if (!sl.isRegistered<LogRepository>()) {
      sl.registerLazySingleton<LogRepository>(() {
        late LogRepositoryImpl repository;

        final buffer = LogBuffer(
          onFlush: (logs) async {
            await repository.onFlush(logs);
          },
        );

        repository = LogRepositoryImpl(
          dao: sl<LogDao>(),
          buffer: buffer,
          routingRepository: sl<LogRoutingRepository>(),
          consoleDataSource: sl<LogConsoleDataSource>(),
          fileDataSource: sl<LogFileDataSource>(),
          remoteDataSource: sl<LogRemoteDataSource>(),
        );

        return repository;
      });
    }

    // 5. Register Logging UseCases
    if (!sl.isRegistered<LogMessageUseCase>()) {
      sl.registerLazySingleton(() => LogMessageUseCase(sl<LogRepository>()));
    }
    if (!sl.isRegistered<ExportLogsUseCase>()) {
      sl.registerLazySingleton(() => ExportLogsUseCase(sl<LogRepository>()));
    }
    if (!sl.isRegistered<PruneLogsUseCase>()) {
      sl.registerLazySingleton(() => PruneLogsUseCase(sl<LogRepository>()));
    }
    if (!sl.isRegistered<FlushLogsUseCase>()) {
      sl.registerLazySingleton(() => FlushLogsUseCase(sl<LogRepository>()));
    }
  }
}

