import 'package:vaultflow_app/core/tasks/domain/entities/background_task.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_result.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';

import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

/// Background task for syncing pending timestamps
///
/// This task periodically syncs any pending timestamps that couldn't be
/// sent to the server due to network issues or other failures.
class TimestampSyncBackgroundTask extends PeriodicBackgroundTask {
  static const _source = 'TimestampSyncTask';

  final TimestampRepository _timestampRepository;
  final LogMessageUseCase _logger;

  TimestampSyncBackgroundTask({
    required TimestampRepository timestampRepository,
    required LogMessageUseCase logger,
  })  : _timestampRepository = timestampRepository,
        _logger = logger;

  @override
  String get taskId => 'timestamp_sync';

  @override
  String get displayName => 'Timestamp Synchronization';

  @override
  Duration get frequency => const Duration(hours: 1);

  @override
  TaskConstraints get constraints => const TaskConstraints(
        networkType: NetworkType.connected,
        requiresBatteryNotLow: false,
      );

  @override
  Future<TaskResult> execute() async {
    try {
      // Perform sync
      final result = await _timestampRepository.syncPendingTimestamps();

      return result.fold(
        (failure) {
          // Handle auth failures gracefully
          if (failure.message.contains('No refresh token') ||
              failure.message.contains('Unauthenticated') ||
              failure.message.contains('401')) {
            return TaskResult.skipped('Auth failure: ${failure.message}');
          }

          _logger.warning(
            'Sync failed: ${failure.message}',
            tag: _source,
            loggerName: 'Timestamp',
          );
          return TaskResult.failure('Sync failed: ${failure.message}');
        },
        (syncCount) {
          if (syncCount > 0) {
            return TaskResult.success('Synced $syncCount timestamp(s)');
          } else {
            return TaskResult.skipped('No pending timestamps');
          }
        },
      );
    } catch (e, st) {
      _logger.error(
        'Sync error',
        tag: _source,
        error: e,
        stackTrace: st,
        loggerName: 'Timestamp',
      );

      return TaskResult.failure(
        'Sync error: $e',
        error: e,
        stackTrace: st,
      );
    }
  }
}

