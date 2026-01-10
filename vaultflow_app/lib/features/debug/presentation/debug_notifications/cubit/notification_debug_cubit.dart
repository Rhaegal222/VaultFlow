import 'package:vaultflow_app/core/notifications/domain/models/notification_payload.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_notifications/cubit/notification_debug_state.dart';
import 'package:vaultflow_app/core/notifications/local/local_notification_datasource.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_action.dart';

class NotificationDebugCubit extends Cubit<NotificationDebugState> {
  final NotificationPort _notificationPort;
  // Temporary cast to access debug methods (since they are not in Port interface for now, or assume Port impl has them)
  // For cleanliness, we should add them to Port, but to speed up debug we can cast or just add to Port.
  // Let's modify Port interface? No, let's keep it clean.
  // We can assume _notificationPort is LocalNotificationDataSource for debug purposes or just return "N/A" if not.

  NotificationDebugCubit(this._notificationPort)
      : super(const NotificationDebugInitial());

  String get debugTimezone {
    if (_notificationPort is! LocalNotificationDataSource) return 'Unknown';
    return _notificationPort.getCurrentTimezone();
  }

  Future<void> checkPermissions() async {
    if (_notificationPort is! LocalNotificationDataSource) {
      emit(const NotificationDebugError('Datasource not local'));
      return;
    }

    // We can't emit complex state without changing state definition.
    // Let's just log or show a snackbar via success/error for now or use a new State.
    // Or better, let's just use requestExactAlarmPermission acting as a check.

    await _notificationPort.requestExactAlarmPermission();
    emit(const NotificationDebugSuccess('Richiesti permessi Exact Alarm'));
  }

  Future<void> showImmediateNotification({
    required String title,
    required String body,
    bool withActions = false,
  }) async {
    emit(const NotificationDebugLoading());
    try {
      final result = await _notificationPort.showNotification(
        id: DateTime.now().millisecondsSinceEpoch % 100000,
        title: title,
        body: body,
        payload: 'debug_immediate',
        subText: 'Debug',
        actions: withActions
            ? [
                const NotificationAction(
                    id: 'TIMESTAMP_START',
                    title: 'Avvia',
                    showsUserInterface: true),
                const NotificationAction(
                    id: 'TIMESTAMP_STOP',
                    title: 'Termina',
                    showsUserInterface: true),
              ]
            : null,
      );

      result.fold(
        (failure) => emit(NotificationDebugError(failure.message)),
        (_) =>
            emit(const NotificationDebugSuccess('Notifica immediata inviata!')),
      );
    } catch (e) {
      emit(NotificationDebugError('Errore: $e'));
    }
  }

  Future<void> scheduleNotification({
    required String title,
    required String body,
    required int seconds,
    bool withActions = false,
  }) async {
    emit(const NotificationDebugLoading());
    try {
      final scheduledTime = DateTime.now().add(Duration(seconds: seconds));
      final id = DateTime.now().millisecondsSinceEpoch % 100000;

      final payload = NotificationPayload.forScheduling(
        type: 'debug_scheduled',
        metadata: {
          'scheduledAt': scheduledTime.toIso8601String(),
          'duration': seconds,
        },
      );

      final result = await _notificationPort.scheduleNotification(
        id: id,
        title: title,
        body: body,
        scheduledDate: scheduledTime,
        payload: payload.toJsonString(),
        subText: 'Debug',
        actions: withActions
            ? [
                const NotificationAction(
                    id: 'TIMESTAMP_START',
                    title: 'Avvia',
                    showsUserInterface: true),
                const NotificationAction(
                    id: 'TIMESTAMP_STOP',
                    title: 'Ferma',
                    showsUserInterface: true),
              ]
            : null,
      );

      result.fold(
        (failure) => emit(NotificationDebugError(failure.message)),
        (_) => emit(const NotificationDebugSuccess(
            'Notifica programmata con successo!')),
      );
      // Refresh pending list after scheduling
      await checkPendingNotifications();
    } catch (e) {
      emit(NotificationDebugError('Errore: $e'));
    }
  }

  Future<void> checkPendingNotifications() async {
    try {
      final result = await _notificationPort.getPendingNotifications();
      result.fold(
        (failure) =>
            emit(NotificationDebugError('Errore recupero: ${failure.message}')),
        (notifications) {
          emit(NotificationDebugLoaded(notifications));
        },
      );
    } catch (e) {
      emit(NotificationDebugError('Errore recupero pendenti: $e'));
    }
  }

  Future<void> cancelNotification(int id) async {
    try {
      await _notificationPort.cancelNotification(id);
      emit(const NotificationDebugSuccess('Notifica cancellata.'));
      await checkPendingNotifications();
    } catch (e) {
      emit(NotificationDebugError('Errore cancellazione: $e'));
    }
  }

  Future<void> cancelAllNotifications() async {
    try {
      await _notificationPort.cancelAllNotifications();
      emit(const NotificationDebugSuccess('Tutte le notifiche cancellate.'));
      await checkPendingNotifications();
    } catch (e) {
      emit(NotificationDebugError('Errore cancellazione totale: $e'));
    }
  }

  Future<void> forceNotification(int id, String title, String body,
      {bool withActions = false}) async {
    // Cancel pending and show immediately with the same properties
    await cancelNotification(id);
    await showImmediateNotification(
      title: title,
      body: body,
      withActions: withActions,
    );
  }
}

