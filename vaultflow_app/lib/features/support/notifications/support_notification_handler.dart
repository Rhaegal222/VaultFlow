import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/notifications/handlers/reverb_subscription_manager.dart';
import 'package:vaultflow_app/core/notifications/local/local_notification_datasource.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class SupportNotificationHandler {
  final ReverbSubscriptionManager _subscriptionManager;
  // final LocalNotificationDataSource _localNotifications;
  final AuthRepository _authRepository;

  SupportNotificationHandler({
    required ReverbSubscriptionManager subscriptionManager,
    required LocalNotificationDataSource localNotifications,
    required AuthRepository authRepository,
  })  : _subscriptionManager = subscriptionManager,
        // _localNotifications = localNotifications,
        _authRepository = authRepository;

  StreamSubscription? _authSubscription;

  void initialize() {
    _monitorAuthState();

    // Also try immediate initialization in case user is already there (unlikely during bootstrap but possible during hot restart)
    final user = _authRepository.currentUser;
    if (user != null) {
      final userId = int.tryParse(user.id) ?? 0;
      _subscribeToUserChannel(userId);
      _subscribedUserId = userId;
    }
  }

  int? _subscribedUserId;

  void _monitorAuthState() {
    _authSubscription = _authRepository.authStateChanges.listen((user) {
      if (user != null) {
        final userId = int.tryParse(user.id) ?? 0;
        // Avoid re-subscribing if already subscribed to this user (e.g. on profile refresh)
        if (_subscribedUserId != userId) {
          debugPrint(
              '[SupportNotificationHandler] Auth state changed: User ${user.id} logged in. Subscribing...');
          _subscribeToUserChannel(userId);
          _subscribedUserId = userId;
        }
      } else {
        debugPrint(
            '[SupportNotificationHandler] Auth state changed: User logged out.');
        _subscribedUserId = null;
        // ReverbClient likely disconnects/clears on logout via ReverbConnectionManager,
        // so we might not need explicit unsubscribe here if the client is destroyed.
      }
    });
  }

  void dispose() {
    _authSubscription?.cancel();
  }

  void _subscribeToUserChannel(int userId) {
    debugPrint(
        '[SupportNotificationHandler] Subscribing to user channel for support events: users.$userId');
    _subscriptionManager.subscribeToChannel(
      channelName: 'users.$userId',
      eventName: 'App\\Events\\SupportIssueCreated',
      callback: (data) {
        debugPrint(
            '[SupportNotificationHandler] Support Issue Created event received (User Channel): $data');
        _handleNotification(data, defaultTitle: 'Nuova Segnalazione (Tua)');
      },
      isPrivate: true,
    );

    // Check for admin/support permissions to subscribe to the general support channel
    final user = _authRepository.currentUser;
    if (user != null && user.permissions.contains('read-debug')) {
      debugPrint(
          '[SupportNotificationHandler] User has read-debug permission. Subscribing to support channel.');
      _subscriptionManager.subscribeToChannel(
        channelName: 'support',
        eventName: 'App\\Events\\SupportIssueCreated',
        callback: (data) {
          debugPrint(
              '[SupportNotificationHandler] Support Issue Created event received (Support Channel): $data');
          _handleNotification(data,
              defaultTitle: 'Nuova Segnalazione (Supporto)');
        },
        isPrivate: true,
      );
    }
  }

  void _handleNotification(dynamic data, {String defaultTitle = 'Notifica'}) {
    try {
      // final issueId = payloadMap['id'];
      // final issueTitle = payloadMap['title'];

      // Match FCM Notification format:
      // Title: "Nuova Segnalazione #ID"
      // Body: Issue Title
      // final displayTitle = issueId != null
      //    ? 'Nuova Segnalazione #$issueId'
      //    : (issueTitle ?? defaultTitle);
      // final displayBody =
      //    issueTitle ?? payloadMap['description'] ?? 'Nuovo evento support';

      // _localNotifications.showNotification(
      //   id: DateTime.now().millisecondsSinceEpoch ~/ 1000,
      //   title: displayTitle,
      //   body: displayBody,
      //   payload: jsonEncode(payloadMap),
      //   subText: 'Supporto',
      // );
    } catch (e) {
      debugPrint('Error handling Support notification: $e');
    }
  }
}

