# Deep Linking Configuration

This document describes how to configure deep linking for the VaultFlow application.

## Overview

Deep linking allows the app to be opened from external sources (emails, SMS, web browsers) directly to specific screens.

We support two types of deep links:

1. **Custom URL Scheme**: `vaultflow://...`
2. **Universal Links** (future): `https://app.vaultflow.app/...`

## Android Configuration

### 1. Update AndroidManifest.xml

Add the following intent filter to `android/app/src/main/AndroidManifest.xml` inside the `<activity>` tag:

```xml
<activity
    android:name=".MainActivity"
    ...>

    <!-- Existing intent filters -->
    <intent-filter>
        <action android:name="android.intent.action.MAIN"/>
        <category android:name="android.intent.category.LAUNCHER"/>
    </intent-filter>

    <!-- Deep Link Intent Filter -->
    <intent-filter>
        <action android:name="android.intent.action.VIEW" />
        <category android:name="android.intent.category.DEFAULT" />
        <category android:name="android.intent.category.BROWSABLE" />

        <!-- Custom URL Scheme -->
        <data
            android:scheme="vaultflow" />
    </intent-filter>

    <!-- Universal Links (Future) -->
    <!-- Uncomment when ready to implement
    <intent-filter android:autoVerify="true">
        <action android:name="android.intent.action.VIEW" />
        <category android:name="android.intent.category.DEFAULT" />
        <category android:name="android.intent.category.BROWSABLE" />

        <data
            android:scheme="https"
            android:host="app.vaultflow.app" />
    </intent-filter>
    -->
</activity>
```

### 2. Test Android Deep Links

```bash
# Test custom scheme
adb shell am start -W -a android.intent.action.VIEW -d "vaultflow://login"
adb shell am start -W -a android.intent.action.VIEW -d "vaultflow://dashboard"
adb shell am start -W -a android.intent.action.VIEW -d "vaultflow://profile"

# Test with parameters
adb shell am start -W -a android.intent.action.VIEW -d "vaultflow://products/123"
adb shell am start -W -a android.intent.action.VIEW -d "vaultflow://error/TIME_SYNC"
```

## iOS Configuration

### 1. Update Info.plist

Add the following to `ios/Runner/Info.plist`:

```xml
<key>CFBundleURLTypes</key>
<array>
    <dict>
        <key>CFBundleTypeRole</key>
        <string>Editor</string>
        <key>CFBundleURLName</key>
        <string>com.vaultflow.app</string>
        <key>CFBundleURLSchemes</key>
        <array>
            <string>vaultflow</string>
        </array>
    </dict>
</array>
```

### 2. Configure Universal Links (Future)

For Universal Links, you'll also need to:

1. Add Associated Domains to `ios/Runner/Runner.entitlements`:

```xml
<key>com.apple.developer.associated-domains</key>
<array>
    <string>applinks:app.vaultflow.app</string>
</array>
```

2. Host an `apple-app-site-association` file at `https://app.vaultflow.app/.well-known/apple-app-site-association`:

```json
{
  "applinks": {
    "apps": [],
    "details": [
      {
        "appID": "TEAM_ID.com.vaultflow.app",
        "paths": ["*"]
      }
    ]
  }
}
```

### 3. Test iOS Deep Links

```bash
# Using xcrun simctl (simulator)
xcrun simctl openurl booted "vaultflow://login"
xcrun simctl openurl booted "vaultflow://dashboard"
xcrun simctl openurl booted "vaultflow://products/123"

# On physical device, test via Safari or Notes app
```

## Supported Deep Link Routes

All routes defined in `lib/core/routing/routes.dart` (AppRoutes class) can be used for deep linking.

### Examples

| Deep Link                     | Description     | Destination        |
| ----------------------------- | --------------- | ------------------ |
| `vaultflow://`                | Open app        | Splash/dashboard   |
| `vaultflow://login`           | Login page      | Login screen       |
| `vaultflow://dashboard`       | Dashboard       | Main home screen   |
| `vaultflow://profile`         | Profile         | User profile       |
| `vaultflow://products/123`    | Product details | Product #123       |
| `vaultflow://error/TIME_SYNC` | Error page      | Time sync error    |
| `vaultflow://timestamp`       | Timestamp       | Timestamp feature  |
| `vaultflow://activities`      | Activities      | Activities/History |

## How It Works

GoRouter automatically handles deep link parsing thanks to its route configuration. When a deep link is opened:

1. The OS passes the URL to the Flutter app
2. GoRouter parses the URL and matches it to the route tree
3. Guards are evaluated (auth, permissions, etc.)
4. If allowed, the user is navigated to the target screen
5. If denied, they are redirected per guard logic (e.g., login)

## Testing Strategy

### Manual Testing

1. Build and install the app
2. Use `adb` (Android) or `xcrun` (iOS) to open deep links
3. Verify correct screen is shown
4. Verify guards work (e.g., login required)

### Automated Testing

Future: Add integration tests that simulate deep link opening

## Security Considerations

1. **Authentication**: Deep links to protected routes will redirect to login if not authenticated
2. **Validation**: All path parameters are validated by the route builders
3. **Rate Limiting**: Consider implementing rate limiting for deep link opens (future)

## Troubleshooting

### Android

- **Issue**: Deep link doesn't open app

  - Check `AndroidManifest.xml` has correct intent filter
  - Verify app is installed: `adb shell pm list packages | grep vaultflow`
  - Check logcat: `adb logcat | grep -i "intent"`

- **Issue**: Wrong screen opens
  - Verify route matches in `routing_tree.g.dart`
  - Check guard logic in `app_router.dart`

### iOS

- **Issue**: Deep link doesn't work

  - Check `Info.plist` has CFBundleURLTypes
  - Rebuild the app after changes
  - Check Xcode console for errors

- **Issue**: Universal Links not working
  - Verify `apple-app-site-association` is hosted correctly
  - Check associated domains entitlement
  - Wait up to 24 hours for Apple CDN to update

## Future Improvements

1. **Branch.io Integration**: For attribution and advanced deep linking
2. **Firebase Dynamic Links**: For cross-platform link sharing
3. **QR Code Support**: Generate QR codes for deep links
4. **Custom Link Shortener**: For user-friendly URLs
5. **Deep Link Analytics**: Track which links are used most

## References

- [Flutter Deep Linking Guide](https://docs.flutter.dev/ui/navigation/deep-linking)
- [GoRouter Deep Linking](https://pub.dev/documentation/go_router/latest/topics/Deep%20linking-topic.html)
- [Android App Links](https://developer.android.com/training/app-links)
- [iOS Universal Links](https://developer.apple.com/ios/universal-links/)
