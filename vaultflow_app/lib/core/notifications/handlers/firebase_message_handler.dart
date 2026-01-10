import 'dart:async';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_payload.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_message_handler.dart';

class FirebaseMessageHandler implements NotificationMessageHandler {
  final FirebaseMessaging _firebaseMessaging;

  FirebaseMessageHandler({FirebaseMessaging? firebaseMessaging})
      : _firebaseMessaging = firebaseMessaging ?? FirebaseMessaging.instance;

  @override
  Future<void> initialize() async {
    // Request permission is handled separately in Phase 2, but we can ensure
    // foreground notification presentation options here if needed.
    await _firebaseMessaging.setForegroundNotificationPresentationOptions(
      alert: true,
      badge: true,
      sound: true,
    );
  }

  @override
  Stream<NotificationPayload> get onForegroundMessage {
    return FirebaseMessaging.onMessage.map(_mapRemoteMessage);
  }

  @override
  Stream<NotificationPayload> get onMessageOpenedApp {
    return FirebaseMessaging.onMessageOpenedApp.map(_mapRemoteMessage);
  }

  @override
  Future<NotificationPayload?> getInitialMessage() async {
    final message = await _firebaseMessaging.getInitialMessage();
    if (message != null) {
      return _mapRemoteMessage(message);
    }
    return null;
  }

  NotificationPayload _mapRemoteMessage(RemoteMessage message) {
    final data = Map<String, dynamic>.from(message.data);

    // If notification fields are present, add them to data or use them as fallback
    if (message.notification != null) {
      data['title'] ??= message.notification!.title;
      data['body'] ??= message.notification!.body;
    }

    return NotificationPayload.fromJson(data);
  }
}

