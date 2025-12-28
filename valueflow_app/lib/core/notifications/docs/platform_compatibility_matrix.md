# Notification Platform Compatibility Matrix

| Feature                     | Android (API 21+) | iOS (14+)        | Notes                                        |
| :-------------------------- | :---------------- | :--------------- | :------------------------------------------- |
| **Push Notifications**      | Full Support      | Full Support     | Requires APNs certs for iOS                  |
| **Local Notifications**     | Full Support      | Full Support     |                                              |
| **Scheduled Notifications** | Full Support      | Full Support     | Exact alarm permission needed on Android 12+ |
| **Action Buttons**          | Supported         | Supported        | Categories required on iOS                   |
| **Images**                  | BigPictureStyle   | Attachments      |                                              |
| **Grouping**                | GroupKey          | ThreadId         |                                              |
| **Foreground Presentation** | Configurable      | Configurable     | `UNNotificationPresentationOptions` on iOS   |
| **Background Handling**     | Headless Task     | Background Fetch | iOS restricted by system                     |
| **Deep Linking**            | Intent Filters    | Universal Links  |                                              |

## Specific Constraints

### Android

- **API 33+**: Runtime permission `POST_NOTIFICATIONS` required.
- **API 31+**: Exact alarm permission required for precise scheduling.
- **Battery Optimization**: Can delay background messages.

### iOS

- **Foreground**: App must explicitly handle presentation options to show alerts while open.
- **Background**: Silent pushes (`content-available: 1`) have low priority and may be throttled.
