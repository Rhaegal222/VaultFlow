import 'package:vaultflow_app/core/notifications/domain/models/notification_payload.dart';

abstract class NotificationMessageHandler {
  Future<void> initialize();
  Stream<NotificationPayload> get onForegroundMessage;
  Stream<NotificationPayload> get onMessageOpenedApp;
  Future<NotificationPayload?> getInitialMessage();
}

