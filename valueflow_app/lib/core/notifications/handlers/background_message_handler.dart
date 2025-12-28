import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

// This must be a top-level function
@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  // Initialize Firebase if necessary (usually handled by main.dart, but good to be safe)
  // await Firebase.initializeApp();

  if (kDebugMode) {
    print('Handling a background message: ${message.messageId}');
  }

  // Note: We cannot rely on DI or other services here easily without
  // re-initializing them. This handler should primarily focus on
  // showing local notifications if the payload is data-only,
  // or letting the OS handle notification-type messages.
}
