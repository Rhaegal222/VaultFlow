import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_action.dart';
import 'package:vaultflow_app/core/notifications/domain/models/pending_notification.dart';

abstract class NotificationPort {
  Stream<String?> get onNotificationTap;

  Future<Either<Failure, void>> showNotification({
    required int id,
    required String title,
    required String body,
    String? payload,
    String? subText,
    List<NotificationAction>? actions,
  });

  /// Schedules a notification to be shown at [scheduledDate].
  ///
  /// If [replaceExisting] is true (default), any existing notification with
  /// the same [id] will be cancelled before scheduling the new one.
  /// This eliminates the need to manually call [cancelNotification] before
  /// scheduling updates.
  Future<Either<Failure, void>> scheduleNotification({
    required int id,
    required String title,
    required String body,
    required DateTime scheduledDate,
    String? payload,
    String? subText,
    List<NotificationAction>? actions,
    bool replaceExisting = true,
  });

  Future<Either<Failure, void>> cancelNotification(int id);

  Future<Either<Failure, void>> cancelAllNotifications();

  /// Cancels all notifications whose payload type matches the given [typePattern].
  /// Supports glob patterns like 'shift_*' to match 'shift_start_reminder',
  /// 'shift_end_reminder', etc.
  Future<Either<Failure, void>> cancelNotificationsByType(String typePattern);

  /// @deprecated Use [cancelNotificationsByType] with pattern 'shift_*' instead
  Future<Either<Failure, void>> cancelAllShiftReminders();

  Future<Either<Failure, List<PendingNotification>>> getPendingNotifications();
}

