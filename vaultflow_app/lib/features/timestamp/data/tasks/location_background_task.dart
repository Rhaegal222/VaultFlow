import 'package:vaultflow_app/core/tasks/domain/entities/background_task.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_result.dart';
import 'package:vaultflow_app/core/location/domain/usecases/get_current_position_usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/location/domain/entities/location_params.dart';

/// Background task for periodic location tracking during active timestamp
///
/// This task tracks the user's location and saves it to the shared SQLite database.
/// It works offline - positions are saved locally and synced when connectivity
/// is restored. Uses the same database file as the main app.
class LocationBackgroundTask extends PeriodicBackgroundTask {
  static const _source = 'LocationTask';

  final GetCurrentPositionUseCase _getCurrentPositionUseCase;
  final TimestampRepository _timestampRepository;
  final LogMessageUseCase _logger;

  LocationBackgroundTask({
    required GetCurrentPositionUseCase getCurrentPositionUseCase,
    required TimestampRepository timestampRepository,
    required LogMessageUseCase logger,
  })  : _getCurrentPositionUseCase = getCurrentPositionUseCase,
        _timestampRepository = timestampRepository,
        _logger = logger;

  @override
  String get taskId => 'location_tracking';

  @override
  String get displayName => 'Location Tracking';

  @override
  Duration get frequency => const Duration(hours: 1);

  @override
  TaskConstraints get constraints => const TaskConstraints(
        networkType: NetworkType.notRequired, // Works offline!
        requiresBatteryNotLow: false,
      );

  @override
  Future<TaskResult> execute() async {
    try {
      _logger.debug(
        'LocationBackgroundTask started',
        tag: _source,
        loggerName: 'Timestamp',
        workerName: taskId,
        origin: LogOrigin.worker,
      );

      // Try local cache first (fast, no network)
      var stateResult = await _timestampRepository.getState(forceOffline: true);

      var hasActiveTimestamp = stateResult.fold(
        (failure) => null, // Local cache failed/empty
        (state) => state.activeTimestamp != null,
      );

      // If local cache is empty, try syncing from server
      if (hasActiveTimestamp == null) {
        _logger.debug(
          'No local cache, trying server sync...',
          tag: _source,
          loggerName: 'Timestamp',
          workerName: taskId,
          origin: LogOrigin.worker,
        );

        stateResult = await _timestampRepository.getState(forceOffline: false);
        hasActiveTimestamp = stateResult.fold(
          (failure) {
            _logger.warning(
              'Could not get timestamp state from server: ${failure.message}',
              tag: _source,
              loggerName: 'Timestamp',
              workerName: taskId,
              origin: LogOrigin.worker,
            );
            return false;
          },
          (state) => state.activeTimestamp != null,
        );
      }

      if (hasActiveTimestamp != true) {
        _logger.debug(
          'No active timestamp - skipping location tracking',
          tag: _source,
          loggerName: 'Timestamp',
          workerName: taskId,
          origin: LogOrigin.worker,
        );
        return TaskResult.skipped('No active timestamp');
      }

      // Get current GPS position
      final positionResult = await _getCurrentPositionUseCase(
        const LocationParams(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 10),
        ),
      );

      return positionResult.fold(
        (failure) {
          _logger.warning(
            'Failed to get current position: ${failure.message}',
            tag: _source,
            loggerName: 'Timestamp',
            workerName: taskId,
            origin: LogOrigin.worker,
          );
          return TaskResult.skipped('Location unavailable: ${failure.message}');
        },
        (position) async {
          final saveResult = await _timestampRepository.savePosition(
            position: position,
          );

          return saveResult.fold(
            (failure) {
              // This might just mean "no active timestamp on server" which is expected
              // when working offline. The position was still saved locally.
              _logger.debug(
                'Position save result: ${failure.message}',
                tag: _source,
                loggerName: 'Timestamp',
                workerName: taskId,
                origin: LogOrigin.worker,
              );
              return TaskResult.success(
                'Position queued locally: ${position.latitude}, ${position.longitude}',
              );
            },
            (_) {
              _logger.debug(
                'Position saved: ${position.latitude}, ${position.longitude}',
                tag: _source,
                loggerName: 'Timestamp',
                workerName: taskId,
                origin: LogOrigin.worker,
              );
              return TaskResult.success(
                'Position saved: ${position.latitude}, ${position.longitude}',
              );
            },
          );
        },
      );
    } catch (e, st) {
      _logger.error(
        'Failed to track location',
        error: e,
        stackTrace: st,
        tag: _source,
        loggerName: 'Timestamp',
        workerName: taskId,
        origin: LogOrigin.worker,
      );

      return TaskResult.failure(
        'Location tracking failed',
        error: e,
        stackTrace: st,
      );
    }
  }
}

