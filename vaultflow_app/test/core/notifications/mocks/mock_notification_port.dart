import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/core/notifications/domain/models/pending_notification.dart';
import 'package:mockito/mockito.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_action.dart';

class MockNotificationPort extends Mock implements NotificationPort {
  final List<Map<String, dynamic>> shownNotifications = [];
  final List<Map<String, dynamic>> scheduledNotifications = [];
  final List<int> cancelledNotifications = [];
  bool cancelledAll = false;

  Failure? failureToReturn;

  @override
  Stream<String?> get onNotificationTap => const Stream.empty();

  @override
  Future<Either<Failure, void>> showNotification({
    required int id,
    required String title,
    required String body,
    String? payload,
    String? subText,
    List<NotificationAction>? actions,
  }) async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    shownNotifications.add({
      'id': id,
      'title': title,
      'body': body,
      'payload': payload,
      'subText': subText,
      'actions': actions,
    });
    return const Right(null);
  }

  @override
  Future<Either<Failure, void>> scheduleNotification({
    required int id,
    required String title,
    required String body,
    required DateTime scheduledDate,
    String? payload,
    String? subText,
    List<NotificationAction>? actions,
    bool replaceExisting = true,
  }) async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    scheduledNotifications.add({
      'id': id,
      'title': title,
      'body': body,
      'scheduledDate': scheduledDate,
      'payload': payload,
      'subText': subText,
      'actions': actions,
    });
    return const Right(null);
  }

  @override
  Future<Either<Failure, void>> cancelNotification(int id) async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    cancelledNotifications.add(id);
    return const Right(null);
  }

  @override
  Future<Either<Failure, void>> cancelAllNotifications() async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    cancelledAll = true;
    return const Right(null);
  }

  @override
  Future<Either<Failure, void>> cancelNotificationsByType(
      String typePattern) async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    return const Right(null);
  }

  @override
  Future<Either<Failure, void>> cancelAllShiftReminders() async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    // Delegate to cancelNotificationsByType
    return cancelNotificationsByType('shift_*');
  }

  @override
  Future<Either<Failure, List<PendingNotification>>>
      getPendingNotifications() async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    return const Right([]);
  }
}

