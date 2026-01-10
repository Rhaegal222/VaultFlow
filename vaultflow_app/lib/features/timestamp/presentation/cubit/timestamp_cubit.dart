import 'dart:io';
import 'package:flutter_foreground_task/flutter_foreground_task.dart';

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/location_params.dart';
import 'package:vaultflow_app/core/location/domain/usecases/check_location_permission_usecase.dart';
import 'package:vaultflow_app/core/location/domain/usecases/get_current_position_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/core/tasks/domain/repositories/background_task_repository.dart';
import 'package:vaultflow_app/core/tasks/domain/services/foreground_service.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/data/models/work_schedule_model.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_status_enum.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/cancel_pending_shift_reminders_usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/check_early_exit_usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/get_offline_status.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/get_timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/save_justification.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/start_timestamp.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/stop_timestamp.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/sync_pending_timestamps.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';

class TimestampCubit extends Cubit<TimestampCubitState> {
  final GetTimestampState getTimestampState;
  final StartTimestamp startTimestampUseCase;
  final StopTimestamp stopTimestampUseCase;
  final SaveJustification saveJustificationUseCase;
  final GetOfflineStatus getOfflineStatusUseCase;
  final SyncPendingTimestamps syncPendingTimestampsUseCase;
  final GetCurrentPositionUseCase getCurrentPositionUseCase;
  final CheckLocationPermissionUseCase checkLocationPermissionUseCase; // NUOVO
  final CancelPendingShiftRemindersUseCase cancelPendingShiftRemindersUseCase;
  final BackgroundTaskRepository backgroundTaskRepository;
  final NotificationPort notificationPort;
  final CheckEarlyExitUseCase checkEarlyExitUseCase;

  final ForegroundService foregroundService;
  final LogMessageUseCase _logger;

  /// Timestamp of last successful fetch (for throttling)
  DateTime? _lastFetchTime;

  /// Minimum interval between API fetches (throttle)
  static const Duration _minFetchInterval = Duration(seconds: 30);

  TimestampCubit({
    required this.getTimestampState,
    required this.startTimestampUseCase,
    required this.stopTimestampUseCase,
    required this.saveJustificationUseCase,
    required this.getOfflineStatusUseCase,
    required this.syncPendingTimestampsUseCase,
    required this.getCurrentPositionUseCase,
    required this.checkLocationPermissionUseCase,
    required this.cancelPendingShiftRemindersUseCase,
    required this.backgroundTaskRepository,
    required this.notificationPort,
    required this.checkEarlyExitUseCase,
    required this.foregroundService,
    required LogMessageUseCase logger,
  })  : _logger = logger,
        super(TimestampInitial());

  Future<void> loadState({
    bool forceOffline = false,
    bool forceRefresh = false,
    String? notificationTitle,
    String? notificationBody,
  }) async {
    if (state is TimestampLoading && !forceRefresh) return;

    final now = DateTime.now();
    if ((!forceRefresh && !forceOffline) && _lastFetchTime != null) {
      if (now.difference(_lastFetchTime!) < _minFetchInterval) {
        return;
      }
    }

    if (state is! TimestampLoading) {
      emit(TimestampLoading());
    }
    final result = await getTimestampState(GetTimestampStateParams(
        forceOffline: forceOffline, forceRefresh: forceRefresh));
    final offlineResult = await getOfflineStatusUseCase();

    result.fold(
      (failure) {
        if (failure is BusinessFailure) {
          emit(TimestampError(failure.message,
              code: failure.code, uiMessageKey: failure.uiMessageKey));
        } else {
          emit(TimestampError(failure.message));
        }
      },
      (state) async {
        final offlineStatus = offlineResult.fold(
          (failure) => null,
          (status) => status,
        );

        final dailyUpdate = state.dailyUpdate;

        // Sync tracking state with active timestamp
        // Check if there is a blocking permission (e.g. sick leave)
        final hasBlockingPermission = dailyUpdate?.permission != null &&
            _isBlockingPermission(dailyUpdate!.permission!);

        if (hasBlockingPermission) {
          // If there is a permission, we must ensure tracking is stopped
          await _stopTracking(
            showNotification: false,
            notificationTitle: notificationTitle ?? '',
            notificationBody: notificationBody ?? '',
          );

          // Force clear active timestamp locally if it exists
          if (state.activeTimestamp != null) {
            // Filter out the active timestamp from dailyTimestamps if present
            final filteredDaily = state.dailyTimestamps
                .where((t) => t.id != state.activeTimestamp!.id)
                .toList();

            final modifiedState = state.copyWith(
              dailyTimestamps: filteredDaily,
              forceNullActiveTimestamp: true,
            );

            emit(TimestampLoaded(modifiedState,
                offlineStatus: offlineStatus, dailyUpdate: dailyUpdate));
            _lastFetchTime = now;
            return; // Exit early as we have emitted
          }
        } else if (state.activeTimestamp != null) {
          _startTracking(
            showNotification: false, // Don't spam notification on every refresh
            notificationTitle: notificationTitle ?? '',
            notificationBody: notificationBody ?? '',
            timestampType: state.activeTimestamp!.type,
          );
        } else {
          // Stop tracking if timestamp is inactive (stopped from any device)
          await _stopTracking(
            showNotification: false,
            notificationTitle: notificationTitle ?? '',
            notificationBody: notificationBody ?? '',
          );
        }

        emit(TimestampLoaded(state,
            offlineStatus: offlineStatus, dailyUpdate: dailyUpdate));
        _lastFetchTime = now;
      },
    );
  }

  Future<void> startTimestamp({
    bool forceOffline = false,
    String? notificationTitle,
    String? notificationBody,
  }) async {
    // Check for blocking permissions before starting
    if (state is TimestampLoaded) {
      final loadedState = state as TimestampLoaded;
      if (loadedState.dailyUpdate?.permission != null &&
          _isBlockingPermission(loadedState.dailyUpdate!.permission!)) {
        emit(const TimestampError(
          'Non puoi iniziare un\'attività con un permesso attivo.',
          code: 'timestamp_error_permission_in_progress',
        ));
        return;
      }
    }

    // On Android, delegate to foreground service when not in offline mode
    // This ensures the operation completes even if the user closes the app
    if (Platform.isAndroid && !forceOffline) {
      await _delegateStartToForegroundService(
        notificationTitle: notificationTitle,
        notificationBody: notificationBody,
      );
      return;
    }

    // Offline mode or non-Android: execute directly
    await _executeStartTimestamp(
      forceOffline: forceOffline,
      notificationTitle: notificationTitle,
      notificationBody: notificationBody,
    );
  }

  /// Internal method to execute start timestamp directly (used for offline mode or fallback)
  Future<void> _executeStartTimestamp({
    required bool forceOffline,
    String? notificationTitle,
    String? notificationBody,
  }) async {
    emit(TimestampLoading());

    final positionResult = await getCurrentPositionUseCase(
      const LocationParams(
        accuracy: LocationAccuracy.high,
        timeLimit: Duration(seconds: 15),
      ),
    );

    positionResult.fold(
      (failure) {
        _logger.error(
          'Failed to get GPS position: ${failure.message}',
          tag: 'TimestampCubit',
          loggerName: 'Timestamp',
        );
        if (failure is BusinessFailure) {
          emit(TimestampError('Unable to get GPS position: ${failure.message}',
              code: failure.code, uiMessageKey: failure.uiMessageKey));
        } else {
          emit(
              TimestampError('Unable to get GPS position: ${failure.message}'));
        }
      },
      (userPosition) async {
        final result = await startTimestampUseCase(StartTimestampParams(
            position: userPosition, forceOffline: forceOffline));

        result.fold(
          (failure) async {
            _logger.error(
              'startTimestamp failed: ${failure.message}',
              tag: 'TimestampCubit',
              loggerName: 'Timestamp',
            );
            if (failure is BusinessFailure) {
              emit(TimestampError(failure.message,
                  code: failure.code, uiMessageKey: failure.uiMessageKey));

              // If the error is TIMESTAMP_ALREADY_ACTIVE, refresh state from backend
              // to sync the UI with the actual server state
              if (failure.code == 'TIMESTAMP_ALREADY_ACTIVE') {
                // Use a small delay to let the error dialog show first
                await Future.delayed(const Duration(milliseconds: 100));
                await loadState(
                  forceRefresh: true,
                  notificationTitle: notificationTitle,
                  notificationBody: notificationBody,
                );
              }
            } else {
              emit(TimestampError(failure.message));
            }
          },
          (state) async {
            // Cancel any pending "Late Start" reminders
            await cancelPendingShiftRemindersUseCase();

            // Start location tracking
            await _startTracking(
              showNotification: true,
              notificationTitle: notificationTitle,
              notificationBody: notificationBody,
              timestampType: state.activeTimestamp?.type,
            );

            // Emit the state returned by the use case
            final offlineResult = await getOfflineStatusUseCase();
            final offlineStatus = offlineResult.fold(
              (failure) => null,
              (status) => status,
            );
            final dailyUpdate = state.dailyUpdate;
            _lastFetchTime = DateTime.now();
            emit(TimestampLoaded(state,
                offlineStatus: offlineStatus, dailyUpdate: dailyUpdate));
          },
        );
      },
    );
  }

  /// Start foreground service to keep process alive, then execute in main isolate.
  /// This ensures the operation completes even if the user closes the app (Xiaomi fix).
  Future<void> _delegateStartToForegroundService({
    String? notificationTitle,
    String? notificationBody,
  }) async {
    try {
      // Start foreground service FIRST to keep the process alive
      // This prevents Xiaomi/OEM from killing the app when user closes it
      await foregroundService.start(
        notificationTitle: 'Timbratura in corso...',
        notificationBody: 'Attendere, operazione in corso',
      );

      _logger.info(
        'Started foreground service for process keep-alive, executing start_timestamp in main isolate',
        tag: 'TimestampCubit',
        loggerName: 'Timestamp',
      );

      // Schedule backup: if main execution hangs/dies, FGS will try in 1 minute
      FlutterForegroundTask.sendDataToTask({'action': 'schedule_backup_start'});
    } catch (e) {
      _logger.warning(
        'Failed to start foreground service, proceeding anyway: $e',
        tag: 'TimestampCubit',
        loggerName: 'Timestamp',
      );
      // Continue anyway - the operation should still work if the user keeps the app open
    }

    try {
      // Execute the operation in the MAIN isolate (not foreground service isolate)
      // The foreground service just keeps the process alive
      await _executeStartTimestamp(
        forceOffline: false,
        notificationTitle: notificationTitle,
        notificationBody: notificationBody,
      );
    } finally {
      // If we are here, the app is still alive. Cancel the backup timer.
      FlutterForegroundTask.sendDataToTask({'action': 'cancel_backup'});
    }
  }

  Future<void> stopTimestamp({
    String? justification,
    bool forceOffline = false,
    String? notificationTitle,
    String? notificationBody,
  }) async {
    // On Android, delegate to foreground service when not in offline mode
    // This ensures the operation completes even if the user closes the app
    if (Platform.isAndroid && !forceOffline) {
      await _delegateStopToForegroundService(
        justification: justification,
        notificationTitle: notificationTitle,
        notificationBody: notificationBody,
      );
      return;
    }

    // Offline mode or non-Android: execute directly
    await _executeStopTimestamp(
      justification: justification,
      forceOffline: forceOffline,
      notificationTitle: notificationTitle,
      notificationBody: notificationBody,
    );
  }

  /// Internal method to execute stop timestamp directly (used for offline mode or fallback)
  Future<void> _executeStopTimestamp({
    String? justification,
    required bool forceOffline,
    String? notificationTitle,
    String? notificationBody,
  }) async {
    emit(TimestampLoading());

    // Get GPS position via Core Module
    final positionResult = await getCurrentPositionUseCase(null);

    positionResult.fold(
      (failure) {
        _logger.error(
          'Failed to get GPS position: ${failure.message}',
          tag: 'TimestampCubit',
          loggerName: 'Timestamp',
        );
        if (failure is BusinessFailure) {
          emit(TimestampError('Unable to get GPS position: ${failure.message}',
              code: failure.code, uiMessageKey: failure.uiMessageKey));
        } else {
          emit(
              TimestampError('Unable to get GPS position: ${failure.message}'));
        }
      },
      (userPosition) async {
        // Pass UserPosition entity directly
        final result = await stopTimestampUseCase(StopTimestampParams(
            position: userPosition,
            justification: justification,
            forceOffline: forceOffline));

        result.fold(
          (failure) async {
            _logger.error(
              'stopTimestamp failed: ${failure.message}',
              tag: 'TimestampCubit',
              loggerName: 'Timestamp',
            );

            // Stop tracking even if API fails - user pressed stop!
            await _stopTracking(
              showNotification: false,
              notificationTitle: notificationTitle ?? '',
              notificationBody: notificationBody ?? '',
            );

            if (failure is BusinessFailure) {
              emit(TimestampError(failure.message,
                  code: failure.code, uiMessageKey: failure.uiMessageKey));
            } else {
              emit(TimestampError(failure.message));
            }
          },
          (state) async {
            // Stop location tracking
            await _stopTracking(
              showNotification: true,
              notificationTitle: notificationTitle ?? '',
              notificationBody: notificationBody ?? '',
            );

            // Emit the state returned by the use case
            final offlineResult = await getOfflineStatusUseCase();
            final offlineStatus = offlineResult.fold(
              (failure) => null,
              (status) => status,
            );
            final dailyUpdate = state.dailyUpdate;
            _lastFetchTime = DateTime.now();
            emit(TimestampLoaded(state,
                offlineStatus: offlineStatus, dailyUpdate: dailyUpdate));
          },
        );
      },
    );
  }

  /// Start foreground service to keep process alive, then execute in main isolate.
  /// This ensures the operation completes even if the user closes the app (Xiaomi fix).
  Future<void> _delegateStopToForegroundService({
    String? justification,
    String? notificationTitle,
    String? notificationBody,
  }) async {
    try {
      // Check if foreground service is running
      final isRunning = await foregroundService.isRunning();

      if (!isRunning) {
        // Start foreground service FIRST to keep the process alive
        // This prevents Xiaomi/OEM from killing the app when user closes it
        await foregroundService.start(
          notificationTitle: 'Timbratura in corso...',
          notificationBody: 'Attendere, operazione in corso',
        );

        _logger.info(
          'Started foreground service for process keep-alive, executing stop_timestamp in main isolate',
          tag: 'TimestampCubit',
          loggerName: 'Timestamp',
        );

        // Schedule backup: if main execution hangs/dies, FGS will try in 1 minute
        FlutterForegroundTask.sendDataToTask(
            {'action': 'schedule_backup_stop'});
      }
    } catch (e) {
      _logger.warning(
        'Failed to start foreground service, proceeding anyway: $e',
        tag: 'TimestampCubit',
        loggerName: 'Timestamp',
      );
      // Continue anyway - the operation should still work if the user keeps the app open
    }

    try {
      // Execute the operation in the MAIN isolate (not foreground service isolate)
      // The foreground service just keeps the process alive
      await _executeStopTimestamp(
        justification: justification,
        forceOffline: false,
        notificationTitle: notificationTitle,
        notificationBody: notificationBody,
      );
    } finally {
      // If we are here, the app is still alive. Cancel the backup timer.
      FlutterForegroundTask.sendDataToTask({'action': 'cancel_backup'});
    }
  }

  Future<void> saveJustification(String reason) async {
    emit(TimestampLoading());
    final result =
        await saveJustificationUseCase(SaveJustificationParams(reason: reason));

    await result.fold(
      (failure) async {
        if (failure is BusinessFailure) {
          emit(TimestampError(failure.message,
              code: failure.code, uiMessageKey: failure.uiMessageKey));
        } else {
          emit(TimestampError(failure.message));
        }
      },
      (_) async {
        await loadState(forceRefresh: true);
      },
    );
  }

  Future<void> syncPending() async {
    emit(TimestampLoading());
    final result = await syncPendingTimestampsUseCase();
    result.fold(
      (failure) {
        _logger.error(
          'Sync failed: ${failure.message}',
          tag: 'TimestampCubit',
          loggerName: 'Timestamp',
        );
        if (failure is BusinessFailure) {
          emit(TimestampError(failure.message,
              code: failure.code, uiMessageKey: failure.uiMessageKey));
        } else {
          emit(TimestampError(failure.message));
        }
      },
      (_) {
        loadState();
      },
    );
  }

  Future<void> _startTracking({
    bool showNotification = true,
    String? notificationTitle,
    String? notificationBody,
    TimestampType? timestampType,
  }) async {
    try {
      // ForegroundService is Android-only - iOS uses background location mode
      if (Platform.isAndroid) {
        final isRunning = await foregroundService.isRunning();
        if (!isRunning) {
          // Check permissions using Core UseCase (not Geolocator directly)
          final permissionResult =
              await checkLocationPermissionUseCase(NoParams());
          final hasPermission = permissionResult.getOrElse(() => false);

          if (hasPermission) {
            // Start foreground service with persistent notification
            final type = timestampType ?? TimestampType.work;
            await foregroundService.start(
              notificationTitle: 'Turno in corso - ${type.apiValue}',
              notificationBody: 'Tocca per aprire l\'app',
            );
          } else {
            _logger.warning(
              'Cannot start Location FGS: Missing permission or check failed',
              tag: 'TimestampCubit',
              loggerName: 'Timestamp',
            );
          }
        }
      }

      // GPS tracking is now handled by ForegroundTask.onRepeatEvent
      // (see app_foreground_task_handler.dart - _trackLocation)
    } catch (e) {
      _logger.warning(
        'Failed to start tracking: $e',
        tag: 'TimestampCubit',
        error: e,
        loggerName: 'Timestamp',
      );
    }
  }

  Future<void> _stopTracking({
    bool showNotification = true,
    required String notificationTitle,
    required String notificationBody,
  }) async {
    try {
      // Stop foreground service (Android only)
      if (Platform.isAndroid) {
        await foregroundService.stop();
      }

      // GPS tracking stops automatically when ForegroundService stops

      if (showNotification &&
          notificationTitle.isNotEmpty &&
          notificationBody.isNotEmpty) {
        await notificationPort.showNotification(
          id: 999,
          title: notificationTitle,
          body: notificationBody,
        );
      }
    } catch (e) {
      _logger.warning(
        'Failed to stop tracking: $e',
        tag: 'TimestampCubit',
        error: e,
        loggerName: 'Timestamp',
      );
    }
  }

  Future<DateTime?> checkEarlyExit(List<WorkScheduleModel> schedule) async {
    final result =
        await checkEarlyExitUseCase(CheckEarlyExitParams(schedule: schedule));
    return result.fold(
      (failure) =>
          null, // On error, assume no warning needed or handle differently
      (scheduledEnd) => scheduledEnd,
    );
  }

  bool _isBlockingPermission(Permission permission) {
    if (permission.status != PermissionStatus.approved) return false;
    // If no specific times, assume it blocks the whole day (e.g. standard daily permission)
    if (permission.activityStartDate == null ||
        permission.activityEndDate == null) {
      return true;
    }

    final now = DateTime.now();
    // Check if now is within the start/end window (inclusive)
    return (now.isAtSameMomentAs(permission.activityStartDate!) ||
            now.isAfter(permission.activityStartDate!)) &&
        (now.isAtSameMomentAs(permission.activityEndDate!) ||
            now.isBefore(permission.activityEndDate!));
  }
}

