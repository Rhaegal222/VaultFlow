import 'dart:async';
import 'package:firebase_messaging/firebase_messaging.dart';

class MockFirebaseMessaging implements FirebaseMessaging {
  bool presentationOptionsSet = false;

  @override
  Future<void> setForegroundNotificationPresentationOptions({
    bool alert = false,
    bool badge = false,
    bool sound = false,
  }) async {
    presentationOptionsSet = true;
  }

  @override
  Future<RemoteMessage?> getInitialMessage() async {
    return null;
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}
