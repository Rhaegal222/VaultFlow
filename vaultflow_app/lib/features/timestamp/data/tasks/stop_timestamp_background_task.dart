import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/background_task.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_result.dart';
import 'package:vaultflow_app/core/location/domain/usecases/get_current_position_usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/location/domain/entities/location_params.dart';

/// Background task to stop the timestamp (marcatempo)
///
/// This task is typically triggered by a notification action (e.g. "Termina" button).
/// It attempts to get the current location and then calls the repository to stop the timestamp.
class StopTimestampBackgroundTask extends BackgroundTask {
  static const _source = 'StopTimestampTask';

  final GetCurrentPositionUseCase _getCurrentPositionUseCase;
  final TimestampRepository _timestampRepository;
  final LogMessageUseCase _logger;

  StopTimestampBackgroundTask({
    required GetCurrentPositionUseCase getCurrentPositionUseCase,
    required TimestampRepository timestampRepository,
    required LogMessageUseCase logger,
  })  : _getCurrentPositionUseCase = getCurrentPositionUseCase,
        _timestampRepository = timestampRepository,
        _logger = logger;

  @override
  String get taskId => 'stop_timestamp';

  @override
  String get displayName => 'Stop Timestamp';

  @override
  TaskConstraints get constraints => const TaskConstraints(
        networkType: NetworkType.notRequired,
        requiresBatteryNotLow: false,
      );

  @override
  Future<TaskResult> execute() async {
    try {
      _logger.info(
        'StopTimestampBackgroundTask started',
        tag: _source,
        loggerName: 'Timestamp',
        workerName: taskId,
        origin: LogOrigin.worker,
      );

      // Step 1: Check if there's an active timestamp to stop
      final stateResult =
          await _timestampRepository.getState(forceRefresh: true);

      final stateCheck = stateResult.fold(
        (failure) {
          _logger.warning(
            'Failed to get current state, proceeding with stop anyway: ${failure.message}',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          return null; // null means we couldn't check, proceed anyway
        },
        (state) => state,
      );

      // If there's no active timestamp, we're done
      if (stateCheck != null && stateCheck.activeTimestamp == null) {
        _logger.info(
          'No active timestamp found, skipping stop',
          tag: _source,
          loggerName: 'Timestamp',
          workerName: taskId,
          origin: LogOrigin.worker,
        );
        return TaskResult.success('No active timestamp to stop');
      }

      // Step 2: Get current GPS position (best effort)
      final positionResult = await _getCurrentPositionUseCase(
        const LocationParams(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 15),
        ),
      );

      UserPosition? positionEntity;

      positionResult.fold(
        (failure) {
          _logger.warning(
            'Failed to get current position for stop timestamp: ${failure.message}',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          // Proceed without position if failed (il repository gestirà il fallback o l'errore)
        },
        (position) {
          positionEntity = position;
        },
      );

      // Step 3: Stop timestamp
      final result = await _timestampRepository.stopTimestamp(
        position: positionEntity,
      );

      return result.fold(
        (failure) {
          _logger.error(
            'Failed to stop timestamp via background task: ${failure.message}',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          return TaskResult.failure(
            'Failed to stop timestamp: ${failure.message}',
          );
        },
        (state) {
          _logger.info(
            'Timestamp stopped successfully via background task',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          return TaskResult.success('Timestamp stopped successfully');
        },
      );
    } catch (e, st) {
      _logger.error(
        'Unexpected error stopping timestamp',
        error: e,
        stackTrace: st,
        tag: _source,
        loggerName: 'Timestamp',
        workerName: taskId,
        origin: LogOrigin.worker,
      );

      return TaskResult.failure(
        'Unexpected error stopping timestamp',
        error: e,
        stackTrace: st,
      );
    }
  }
}

