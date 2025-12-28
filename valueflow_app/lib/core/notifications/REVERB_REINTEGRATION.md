# Reverb WebSocket Reintegration Guide

## Status

**Temporarily Removed** due to `pusher_client` 2.0.0 compatibility issues

## Why Was It Removed?

The `pusher_client` package (dependency of `laravel_echo`) had critical build issues:

- **Android**: Missing namespace in `build.gradle` (AGP 8+ requirement)
- **iOS**: Sodium library incompatible with iOS Simulator (arm64 architecture)

## What Was Removed?

1. **Dependencies** (`pubspec.yaml`):

   - `laravel_echo: ^1.0.0-beta.1`
   - `pusher_client: ^2.0.0`

2. **Files**:

   - `lib/core/notifications/reverb/reverb_client.dart`
   - `lib/core/notifications/handlers/reverb_message_handler.dart`

3. **DI Registrations** (`lib/core/notifications/notification_di.dart`):
   - `ReverbClient`
   - `ReverbMessageHandler`

## Configuration Still Present

The Reverb configuration keys remain in `app_config.dart`:

- `reverbKey`
- `reverbHost`

These can be used immediately when Reverb is reintegrated.

## Reintegration Steps

### 1. Check for Updated Packages

Before reintegrating, verify that newer versions are available:

```bash
# Check if newer versions fix the issues
flutter pub outdated
```

Look for:

- `pusher_client` > 2.0.0 (with namespace fix)
- `laravel_echo` stable version (not beta)
- Alternative packages (e.g., `pusher_websocket_flutter`)

### 2. Add Dependencies

```yaml
# pubspec.yaml
dependencies:
  laravel_echo: ^1.0.0 # or newer stable
  pusher_client: ^2.1.0 # or newer with fixes
```

### 3. Restore Files

#### `lib/core/notifications/reverb/reverb_client.dart`

Implement WebSocket client wrapping `laravel_echo`:

- Connection management
- Channel subscriptions
- Event listeners
- Authentication with headers

#### `lib/core/notifications/handlers/reverb_message_handler.dart`

Handle incoming Reverb events:

- Parse event data to `NotificationPayload`
- Trigger local notifications
- Handle user-specific channels

### 4. Update DI Registration

Add to `lib/core/notifications/notification_di.dart`:

```dart
// REVERB (WebSocket)
sl.registerLazySingleton(() => ReverbClient());
sl.registerLazySingleton(() => ReverbMessageHandler(
  client: sl<ReverbClient>(),
  localNotifications: sl<NotificationPort>() as LocalNotificationDataSource,
));
```

### 5. Fix Android Build Issues (if needed)

If `pusher_client` still lacks namespace:

```bash
# Edit ~/.pub-cache/hosted/pub.dev/pusher_client-VERSION/android/build.gradle
# Add inside android { } block:
namespace "com.github.chinloyal.pusher_client"
```

### 6. Test iOS Compatibility

```bash
cd ios && pod install && cd ..
flutter run -d "iPhone Simulator"
```

Verify Sodium library works with simulator.

### 7. Implementation Checklist

- [ ] Add dependencies
- [ ] Restore `reverb_client.dart`
- [ ] Restore `reverb_message_handler.dart`
- [ ] Update `notification_di.dart`
- [ ] Test Android build
- [ ] Test iOS build (device + simulator)
- [ ] Test WebSocket connection
- [ ] Verify event parsing
- [ ] Test notification triggering

## Alternative: Consider Other Packages

If `pusher_client` continues to have issues, consider:

- **pusher_websocket_flutter**: More actively maintained
- **socket_io_client**: Generic WebSocket (requires backend changes)
- **web_socket_channel**: Lower-level implementation

## Current Notification Capabilities (Without Reverb)

The app currently supports:**✅ Firebase Push Notifications**: Remote notifications from backend

- ✅ **Local Notifications**: Scheduled and immediate notifications
- ✅ **Notification Routing**: Deep linking and payload handling
- ✅ **User Preferences**: Granular notification settings

**❌ Missing (Reverb)**:

- Real-time in-app notifications
- Instant event broadcasting
- Live feed updates

## Testing After Reintegration

1. **Connection Test**: Verify WebSocket connects to Reverb server
2. **Channel Subscribe**: Test private channel authentication
3. **Event Receive**: Trigger backend event and verify app receives it
4. **Notification Display**: Ensure Reverb events trigger local notifications
5. **Error Handling**: Test connection failures and reconnection logic

## References

- **Git History**: Check commits around 2025-11-24 for removed code
- **Notification Protocol**: `protocols/core/NOTIFICATION_PROTOCOL.json` Phase 8
- **Implementation Plan**: `.gemini/antigravity/.../implementation_plan.md`
