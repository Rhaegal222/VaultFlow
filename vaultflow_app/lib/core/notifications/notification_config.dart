import 'package:vaultflow_app/app/config/app_config.dart';

class NotificationConfig {
  // Android Channels
  static const String defaultChannelId = 'default_channel';
  static const String defaultChannelName = 'Notifiche Generali';
  static const String defaultChannelDescription =
      'Canale per le notifiche generali dell\'app';

  static const String urgentChannelId = 'urgent_channel';
  static const String urgentChannelName = 'Notifiche Urgenti';
  static const String urgentChannelDescription =
      'Canale per le notifiche urgenti e critiche';

  // iOS Categories
  static const String categoryDefault = 'default_category';
  static const String categoryUrgent = 'urgent_category';

  // Notification Expiry Tolerances
  // Different notification types have different urgency levels.
  // Shift reminders are time-sensitive and should expire quickly.

  /// Default tolerance for generic notifications (30 min)
  static const Duration defaultExpiryTolerance = Duration(minutes: 30);

  /// Pre-shift reminders (before stamping): very short tolerance (2 min)
  /// These are reminders to START your shift - if you're late, you don't need the reminder
  static const Duration shiftStartExpiryTolerance = Duration(minutes: 2);

  /// Post-shift / end reminders: short tolerance (5 min)
  /// These are reminders to END your shift
  static const Duration shiftEndExpiryTolerance = Duration(minutes: 5);

  /// Late start reminders (missed clock-in): short tolerance (5 min)
  static const Duration shiftLateExpiryTolerance = Duration(minutes: 5);

  /// Get the appropriate expiry tolerance for a notification type
  static Duration getExpiryToleranceForType(String? notificationType) {
    switch (notificationType) {
      case 'shift_start_reminder':
        return shiftStartExpiryTolerance;
      case 'shift_end_reminder':
        return shiftEndExpiryTolerance;
      case 'shift_late_reminder':
        return shiftLateExpiryTolerance;
      default:
        return defaultExpiryTolerance;
    }
  }

  // Environment-specific rules
  static bool get enableLogging {
    return AppConfig.env == 'dev' || AppConfig.logLevel == 'debug';
  }

  static bool get areMarketingNotificationsEnabled {
    // Disable marketing notifications in DEV by default
    return AppConfig.env != 'dev';
  }
}

