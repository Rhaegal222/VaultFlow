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

/// Background task to start the timestamp (marcatempo)
///
/// This task is designed to run in a foreground service context to ensure
/// the operation completes even if the user closes the app (especially on
/// Xiaomi and other devices with aggressive battery management).
///
/// Flow:
/// 1. Get current GPS position
/// 2. Check if there's already an active timestamp (via getState)
/// 3. If activeTimestamp != null → return success (already clocked in)
/// 4. If activeTimestamp == null → call startTimestamp API
/// 5. Return success/failure based on result
class StartTimestampBackgroundTask extends BackgroundTask {
  static const _source = 'StartTimestampTask';

  final GetCurrentPositionUseCase _getCurrentPositionUseCase;
  final TimestampRepository _timestampRepository;
  final LogMessageUseCase _logger;

  StartTimestampBackgroundTask({
    required GetCurrentPositionUseCase getCurrentPositionUseCase,
    required TimestampRepository timestampRepository,
    required LogMessageUseCase logger,
  })  : _getCurrentPositionUseCase = getCurrentPositionUseCase,
        _timestampRepository = timestampRepository,
        _logger = logger;

  @override
  String get taskId => 'start_timestamp';

  @override
  String get displayName => 'Start Timestamp';

  @override
  TaskConstraints get constraints => const TaskConstraints(
        networkType: NetworkType.connected, // Requires network for API call
        requiresBatteryNotLow: false,
      );

  @override
  Future<TaskResult> execute() async {
    try {
      _logger.info(
        'StartTimestampBackgroundTask started',
        tag: _source,
        loggerName: 'Timestamp',
        workerName: taskId,
        origin: LogOrigin.worker,
      );

      // Step 1: Check if there's already an active timestamp
      final stateResult =
          await _timestampRepository.getState(forceRefresh: true);

      final stateCheck = stateResult.fold(
        (failure) {
          _logger.warning(
            'Failed to get current state, proceeding with start anyway: ${failure.message}',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          return null; // null means we couldn't check, proceed anyway
        },
        (state) => state,
      );

      // If there's already an active timestamp, we're done
      if (stateCheck?.activeTimestamp != null) {
        _logger.info(
          'Timestamp already active (id: ${stateCheck!.activeTimestamp!.id}), skipping start',
          tag: _source,
          loggerName: 'Timestamp',
          workerName: taskId,
          origin: LogOrigin.worker,
        );
        return TaskResult.success('Timestamp already active');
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
            'Failed to get current position for start timestamp: ${failure.message}',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          // Proceed without position - the repository will handle fallback or error
        },
        (position) {
          positionEntity = position;
        },
      );

      // Step 3: Start timestamp
      final result = await _timestampRepository.startTimestamp(
        position: positionEntity,
      );

      return result.fold(
        (failure) {
          _logger.error(
            'Failed to start timestamp via background task: ${failure.message}',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          return TaskResult.failure(
            'Failed to start timestamp: ${failure.message}',
          );
        },
        (state) {
          _logger.info(
            'Timestamp started successfully via background task',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          return TaskResult.success('Timestamp started successfully');
        },
      );
    } catch (e, st) {
      _logger.error(
        'Unexpected error starting timestamp',
        error: e,
        stackTrace: st,
        tag: _source,
        loggerName: 'Timestamp',
        workerName: taskId,
        origin: LogOrigin.worker,
      );

      return TaskResult.failure(
        'Unexpected error starting timestamp',
        error: e,
        stackTrace: st,
      );
    }
  }
}

