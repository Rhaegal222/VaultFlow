import 'package:vaultflow_app/core/tasks/domain/repositories/background_task_repository.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';
import 'package:vaultflow_app/core/tasks/data/datasources/workmanager_datasource.dart';

import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

/// Service for initializing and managing background tasks in the main app
class BackgroundTaskService {
  static const _source = 'BgTaskService';

  final BackgroundTaskRepository _repository;
  final WorkManagerDataSource _workManagerDataSource;
  final LogMessageUseCase _logger;

  BackgroundTaskService({
    required BackgroundTaskRepository repository,
    required WorkManagerDataSource workManagerDataSource,
    LogMessageUseCase? logger,
  })  : _repository = repository,
        _workManagerDataSource = workManagerDataSource,
        _logger = logger ?? GetIt.I<LogMessageUseCase>();

  /// Initialize the background task system
  Future<void> initialize({
    required void Function() callbackDispatcher,
  }) async {
    try {
      await _workManagerDataSource.initialize(
        callbackDispatcher: callbackDispatcher,
      );
    } catch (e, st) {
      _logger.error('Failed to initialize [$_source] ❌',
          error: e, stackTrace: st);
      rethrow;
    }
  }

  /// Schedule all required background tasks
  Future<void> scheduleAllTasks() async {
    try {
      // Schedule timestamp sync (every hour)
      await _repository.schedulePeriodic(
        taskId: 'timestamp_sync',
        frequency: const Duration(hours: 1),
        constraints: const TaskConstraints(
          networkType: NetworkType.connected,
        ),
      );
    } catch (e, st) {
      _logger.error('Failed to schedule tasks [$_source] ❌',
          error: e, stackTrace: st);
      rethrow;
    }
  }

  /// Cancel all scheduled tasks
  Future<void> cancelAllTasks() async {
    try {
      await _repository.cancelAllTasks();
    } catch (e, st) {
      _logger.error('Failed to cancel tasks [$_source] ❌',
          error: e, stackTrace: st);
      rethrow;
    }
  }
}

