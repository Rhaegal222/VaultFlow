// File generated manually from google-services.json and GoogleService-Info.plist
// ignore_for_file: type=lint
import 'package:firebase_core/firebase_core.dart' show FirebaseOptions;
import 'package:flutter/foundation.dart'
    show defaultTargetPlatform, kIsWeb, TargetPlatform;

/// Default [FirebaseOptions] for use with your Firebase apps.
class DefaultFirebaseOptions {
  static FirebaseOptions get currentPlatform {
    if (kIsWeb) {
      throw UnsupportedError(
        'DefaultFirebaseOptions have not been configured for web - '
        'you can reconfigure this by running the FlutterFire CLI again.',
      );
    }
    switch (defaultTargetPlatform) {
      case TargetPlatform.android:
        return android;
      case TargetPlatform.iOS:
        return ios;
      case TargetPlatform.macOS:
        throw UnsupportedError(
          'DefaultFirebaseOptions have not been configured for macos - '
          'you can reconfigure this by running the FlutterFire CLI again.',
        );
      case TargetPlatform.windows:
        throw UnsupportedError(
          'DefaultFirebaseOptions have not been configured for windows - '
          'you can reconfigure this by running the FlutterFire CLI again.',
        );
      case TargetPlatform.linux:
        throw UnsupportedError(
          'DefaultFirebaseOptions have not been configured for linux - '
          'you can reconfigure this by running the FlutterFire CLI again.',
        );
      default:
        throw UnsupportedError(
          'DefaultFirebaseOptions are not supported for this platform.',
        );
    }
  }

  static const FirebaseOptions android = FirebaseOptions(
    apiKey: 'AIzaSyCNIzxnfXRNeVa3AzXZRbHLJk7T9Nzx_zo',
    appId: '1:239949078704:android:1aaeff73906327761c5b75',
    messagingSenderId: '239949078704',
    projectId: 'VaultFlow-mobile-8c7c5',
    storageBucket: 'VaultFlow-mobile-8c7c5.firebasestorage.app',
  );

  static const FirebaseOptions ios = FirebaseOptions(
    apiKey: 'AIzaSyBij8Atl2nfmbR7tG9R5_EqNRUzLQOmEFM',
    appId: '1:239949078704:ios:a3b40cb9b06c86e01c5b75',
    messagingSenderId: '239949078704',
    projectId: 'VaultFlow-mobile-8c7c5',
    storageBucket: 'VaultFlow-mobile-8c7c5.firebasestorage.app',
    iosBundleId: 'com.vaultflow.VaultFlowmobile',
  );
}
