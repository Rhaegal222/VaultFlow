import 'package:vaultflow_app/core/error/failure.dart';

/// Base exception for notification related errors
abstract class NotificationException implements Exception {
  final String message;
  final dynamic originalError;

  NotificationException(this.message, [this.originalError]);

  @override
  String toString() =>
      'NotificationException: $message (Original: $originalError)';
}

class NotificationPermissionDeniedException extends NotificationException {
  NotificationPermissionDeniedException([dynamic originalError])
      : super('Notification permission denied', originalError);
}

class NotificationTokenRegistrationFailedException
    extends NotificationException {
  NotificationTokenRegistrationFailedException([dynamic originalError])
      : super('Failed to register push token', originalError);
}

class NotificationDisplayFailedException extends NotificationException {
  NotificationDisplayFailedException([dynamic originalError])
      : super('Failed to display notification', originalError);
}

class NotificationSchedulingFailedException extends NotificationException {
  NotificationSchedulingFailedException([dynamic originalError])
      : super('Failed to schedule notification', originalError);
}

class GenericNotificationException extends NotificationException {
  GenericNotificationException(super.message, [super.originalError]);
}

// Map exceptions to Failures
class NotificationFailure extends Failure {
  const NotificationFailure(super.message);

  factory NotificationFailure.fromException(NotificationException e) {
    return NotificationFailure(e.message);
  }
}

