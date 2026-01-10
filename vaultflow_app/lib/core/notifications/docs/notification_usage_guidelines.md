# Notification API Usage Guidelines

## Overview

This document provides guidelines for using the core notifications module, including the recent enhancements to simplify notification scheduling.

---

## Changelog

### V4 Enhancements (2025-12-14)

| Feature               | Before                                                        | After                                                             |
| --------------------- | ------------------------------------------------------------- | ----------------------------------------------------------------- |
| **replaceExisting**   | Manual `cancelNotification()` before `scheduleNotification()` | Auto-cancel via `replaceExisting: true` (default)                 |
| **Payload Building**  | Manual `jsonEncode(payloadMap)`                               | Use `NotificationPayload.forScheduling().toJsonString()`          |
| **Type Cancellation** | `cancelAllShiftReminders()` only                              | Generic `cancelNotificationsByType('shift_*')` with glob patterns |
| **hasActions**        | Feature must add to payload                                   | Core auto-injects based on actions parameter                      |

---

## API Reference

### scheduleNotification

```dart
await notificationPort.scheduleNotification(
  id: notificationId,
  title: 'Reminder',
  body: 'Your shift starts soon',
  scheduledDate: reminderTime,
  payload: NotificationPayload.forScheduling(
    type: 'shift_start_reminder',
    metadata: {'start': '09:00', 'end': '18:00'},
  ).toJsonString(),
  subText: 'Marcatempo',
  actions: [NotificationAction(id: 'START', title: 'Avvia')],
  replaceExisting: true, // Default - auto-cancels existing with same ID
);
```

### cancelNotificationsByType

```dart
// Cancel all shift reminders
await notificationPort.cancelNotificationsByType('shift_*');

// Cancel specific type
await notificationPort.cancelNotificationsByType('shift_start_reminder');

// Cancel all debug notifications
await notificationPort.cancelNotificationsByType('debug_*');
```

---

## Best Practices

1. **Use `NotificationPayload.forScheduling()`** for consistent payload structure
2. **Include `type` in payload** for type-based cancellation
3. **Don't manually call `cancelNotification`** before scheduling - use `replaceExisting: true`
4. **Avoid hardcoding `hasActions`** - core auto-injects it
