import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/tasks/data/datasources/task_storage_datasource.dart';
import 'package:vaultflow_app/core/tasks/data/datasources/workmanager_datasource.dart';
import 'package:vaultflow_app/core/tasks/data/repositories/background_task_repository_impl.dart';
import 'package:vaultflow_app/core/tasks/data/services/foreground_service_impl.dart';
import 'package:vaultflow_app/core/tasks/domain/repositories/background_task_repository.dart';
import 'package:vaultflow_app/core/tasks/domain/services/foreground_service.dart';
import 'package:vaultflow_app/core/tasks/infrastructure/background_task_service.dart';
import 'package:vaultflow_app/core/tasks/domain/services/communication_service.dart';
import 'package:vaultflow_app/core/tasks/data/services/communication_service_impl.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:shared_preferences/shared_preferences.dart';

class TasksModule extends FeatureModule {
  @override
  String get id => 'tasks';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // DataSources
    if (!sl.isRegistered<TaskStorageDataSource>()) {
      sl.registerLazySingleton<TaskStorageDataSource>(
        () => TaskStorageDataSource(sl<SharedPreferences>()),
      );
    }

    if (!sl.isRegistered<WorkManagerDataSource>()) {
      sl.registerLazySingleton<WorkManagerDataSource>(
        () => WorkManagerDataSource(),
      );
    }

    // Repositories
    if (!sl.isRegistered<BackgroundTaskRepository>()) {
      sl.registerLazySingleton<BackgroundTaskRepository>(
        () => BackgroundTaskRepositoryImpl(
          workManagerDataSource: sl<WorkManagerDataSource>(),
          taskStorageDataSource: sl<TaskStorageDataSource>(),
        ),
      );
    }

    // Services
    if (!sl.isRegistered<BackgroundTaskService>()) {
      sl.registerLazySingleton<BackgroundTaskService>(
        () => BackgroundTaskService(
          repository: sl<BackgroundTaskRepository>(),
          workManagerDataSource: sl<WorkManagerDataSource>(),
        ),
      );
    }

    if (!sl.isRegistered<ForegroundService>()) {
      sl.registerLazySingleton<ForegroundService>(
        () => ForegroundServiceImpl(),
      );
    }

    if (!sl.isRegistered<CommunicationService>()) {
      sl.registerLazySingleton<CommunicationService>(
        () => CommunicationServiceImpl(),
      );
    }
  }
}

