// ============================================================================
// FIREBASE CONFIGURATION - TEMPLATE PLACEHOLDER
// ============================================================================
//
// This file will be OVERWRITTEN when you run `flutterfire configure`.
//
// SETUP INSTRUCTIONS:
// 1. Create a new Firebase project at https://console.firebase.google.com
// 2. Install FlutterFire CLI: dart pub global activate flutterfire_cli
// 3. Run: flutterfire configure
// 4. Select your Firebase project and platforms (Android, iOS)
// 5. This file will be regenerated with your project's configuration
//
// IMPORTANT: Do NOT commit sensitive API keys to version control.
// Consider using .gitignore or environment-specific config files.
// ============================================================================

// ignore_for_file: type=lint
import 'package:firebase_core/firebase_core.dart' show FirebaseOptions;
import 'package:flutter/foundation.dart'
    show defaultTargetPlatform, kIsWeb, TargetPlatform;

/// Default [FirebaseOptions] for use with your Firebase apps.
///
/// This is a PLACEHOLDER configuration. Run `flutterfire configure`
/// to generate actual Firebase credentials for your project.
class DefaultFirebaseOptions {
  static FirebaseOptions get currentPlatform {
    if (kIsWeb) {
      throw UnsupportedError(
        'DefaultFirebaseOptions have not been configured for web - '
        'run `flutterfire configure` to set up Firebase.',
      );
    }
    switch (defaultTargetPlatform) {
      case TargetPlatform.android:
        return android;
      case TargetPlatform.iOS:
        return ios;
      case TargetPlatform.macOS:
      case TargetPlatform.windows:
      case TargetPlatform.linux:
        throw UnsupportedError(
          'DefaultFirebaseOptions have not been configured for ${defaultTargetPlatform.name} - '
          'run `flutterfire configure` to set up Firebase.',
        );
      default:
        throw UnsupportedError(
          'DefaultFirebaseOptions are not supported for this platform.',
        );
    }
  }

  // ┌─────────────────────────────────────────────────────────────────────────┐
  // │ PLACEHOLDER VALUES - Will be replaced by `flutterfire configure`       │
  // └─────────────────────────────────────────────────────────────────────────┘

  static const FirebaseOptions android = FirebaseOptions(
    apiKey: 'YOUR_ANDROID_API_KEY',
    appId: 'YOUR_ANDROID_APP_ID',
    messagingSenderId: 'YOUR_MESSAGING_SENDER_ID',
    projectId: 'YOUR_PROJECT_ID',
    storageBucket: 'YOUR_PROJECT_ID.firebasestorage.app',
  );

  static const FirebaseOptions ios = FirebaseOptions(
    apiKey: 'YOUR_IOS_API_KEY',
    appId: 'YOUR_IOS_APP_ID',
    messagingSenderId: 'YOUR_MESSAGING_SENDER_ID',
    projectId: 'YOUR_PROJECT_ID',
    storageBucket: 'YOUR_PROJECT_ID.firebasestorage.app',
    iosBundleId: 'com.example.app', // Will match your BUNDLE_ID
  );
}
