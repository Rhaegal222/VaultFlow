import 'dart:async';
import 'package:vaultflow_app/core/notifications/ports/notification_message_handler.dart';
import 'package:vaultflow_app/core/notifications/routing/notification_router.dart';

class NotificationClickHandler {
  final NotificationMessageHandler _messageHandler;
  final NotificationRouter _router;
  StreamSubscription? _subscription;

  NotificationClickHandler(this._messageHandler, this._router);

  Future<void> initialize() async {
    // Check for initial message (app launched from terminated state)
    final initialMessage = await _messageHandler.getInitialMessage();
    if (initialMessage != null) {
      _router.handleNotification(initialMessage);
    }

    // Listen for messages when app is in background and opened
    _subscription = _messageHandler.onMessageOpenedApp.listen((payload) {
      _router.handleNotification(payload);
    });
  }

  void dispose() {
    _subscription?.cancel();
  }
}

