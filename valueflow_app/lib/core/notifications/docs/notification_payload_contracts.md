# Backend Notification Contracts

This document defines the expected JSON structure for notifications sent from the backend to the mobile app.

## Base Payload Structure

Every notification sent via FCM/APNs should follow this structure in the `data` field (for data-only messages) or mixed with `notification` field.

```json
{
  "id": "uuid-v4",
  "type": "notification_type_enum",
  "title": "Notification Title",
  "body": "Notification Body",
  "route": "/app/route/path",
  "image_url": "https://example.com/image.png",
  "group_key": "group_id",
  "metadata": {
    "tracking_id": "xyz",
    "priority": "high"
  },
  "actions": [
    {
      "id": "action_1",
      "label": "Approve",
      "action_type": "api_call",
      "payload": "/api/approve/123"
    }
  ]
}
```

## Notification Types

### 1. Chat Message (`chat_message`)

Used for incoming chat messages.

```json
{
  "type": "chat_message",
  "entity_id": "chat_123",
  "route": "/chat/123",
  "title": "New Message",
  "body": "User: Hello!"
}
```

### 2. System Alert (`system_alert`)

Used for critical system alerts.

```json
{
  "type": "system_alert",
  "title": "System Maintenance",
  "body": "Maintenance in 5 mins",
  "metadata": {
    "severity": "critical"
  }
}
```

### 3. Reminder (`reminder`)

Used for scheduled reminders.

```json
{
  "type": "reminder",
  "title": "Task Due",
  "body": "Submit report",
  "actions": [
    {
      "id": "mark_done",
      "label": "Mark as Done",
      "action_type": "api_call",
      "payload": "/api/tasks/123/complete"
    }
  ]
}
```
