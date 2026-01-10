import 'package:vaultflow_app/core/tasks/domain/entities/background_task.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_result.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_action.dart';

import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

class CheckShiftLateStartTask implements BackgroundTask {
  final TimestampRepository _timestampRepository;
  final NotificationPort _notificationPort;
  final LogMessageUseCase _logger;

  CheckShiftLateStartTask(
    this._timestampRepository,
    this._notificationPort,
    this._logger,
  );

  @override
  String get taskId => 'check_shift_late_start';

  @override
  String get displayName => 'Check Shift Late Start';

  @override
  TaskConstraints get constraints => const TaskConstraints.none();

  @override
  Future<TaskResult> execute([Map<String, dynamic>? inputData]) async {
    try {
      // 1. Check if user is already clocked in
      final stateResult = await _timestampRepository.getState();
      if (stateResult.isLeft()) {
        _logger.warning(
          'Failed to get timestamp state.',
          tag: 'CheckShiftLateStartTask',
          loggerName: 'Timestamp',
        );
        return TaskResult.failure('Failed to get timestamp state');
      }
      final state = stateResult.getOrElse(() => throw Exception('Unreachable'));

      if (state.isActive) {
        return TaskResult.success('User is already clocked in');
      }

      // 2. Access Daily Update from state (already unified in getState)
      final dailyUpdate = state.dailyUpdate;

      if (dailyUpdate == null) {
        return TaskResult.success('No daily update available');
      }

      if (!dailyUpdate.isWorkingDay) {
        return TaskResult.success('Not a working day');
      }

      if (dailyUpdate.permission != null) {
        return TaskResult.success('User has active permission');
      }

      if (dailyUpdate.activity != null) {
        return TaskResult.success('User has planned activity');
      }

      // 3. Send Notification
      await _notificationPort.showNotification(
        id: 999999, // Special ID for late start
        title: 'Sei in ritardo!',
        body:
            'Il tuo turno è iniziato ma non hai ancora timbrato. Ricordati di fare START!',
        payload: 'shift_late_alert',
        subText: 'Marcatempo',
        actions: [
          const NotificationAction(
              id: 'TIMESTAMP_START', title: 'Avvia', showsUserInterface: true),
        ],
      );

      return TaskResult.success('Late notification sent');
    } catch (e, st) {
      _logger.error(
        'Error executing task: $e',
        tag: 'CheckShiftLateStartTask',
        error: e,
        stackTrace: st,
        loggerName: 'Timestamp',
      );
      return TaskResult.failure(e.toString(), error: e, stackTrace: st);
    }
  }
}

