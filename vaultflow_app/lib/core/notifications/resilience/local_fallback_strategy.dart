import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';

class LocalFallbackStrategy {
  final NotificationPort _localNotifications;

  LocalFallbackStrategy(this._localNotifications);

  /// Schedules a local notification as a fallback for a critical expected push.
  /// e.g. If a shift starts in 1 hour, schedule a local reminder now.
  /// If the push comes, we cancel this local one.
  Future<void> scheduleFallback({
    required String id,
    required String title,
    required String body,
    required DateTime expectedTime,
  }) async {
    // We use a unique ID derived from the business ID to allow cancellation
    final notificationId = id.hashCode;

    await _localNotifications.scheduleNotification(
      id: notificationId,
      title: title,
      body: body,
      scheduledDate: expectedTime,
      payload: 'fallback_for_$id',
    );
  }

  /// Cancels the fallback notification if the push arrived successfully.
  Future<void> cancelFallback(String id) async {
    final notificationId = id.hashCode;
    await _localNotifications.cancelNotification(notificationId);
  }
}

