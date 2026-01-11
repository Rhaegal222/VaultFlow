// ignore_for_file: one_member_abstracts

/// Service for managing foreground tasks.
///
/// Implements a SINGLE foreground service that can coordinate multiple
/// background tasks (location tracking, sync, uploads, etc.) following
/// Android best practices for API 34+.
abstract class ForegroundService {
  /// Sets the global entry point for the foreground task.
  void setEntryPoint(Function entryPoint);

  /// Initializes the service with channel configuration.
  ///
  /// [channelId] - Unique identifier for the notification channel
  /// [channelName] - User-visible name for the notification channel
  /// [channelDescription] - Description shown in system settings
  /// [iconName] - Name of the notification icon resource
  /// [buttons] - List of action button labels
  /// [taskIntervalMs] - Interval between task executions in milliseconds
  /// [autoRunOnBoot] - Whether to start service automatically on device boot
  Future<void> initialize({
    required String channelId,
    required String channelName,
    String? channelDescription,
    String? iconName,
    List<String>? buttons,
    int? taskIntervalMs,
    bool autoRunOnBoot,
  });

  /// Starts the foreground service with the given notification content.
  Future<void> start({
    required String notificationTitle,
    required String notificationBody,
  });

  /// Stops the foreground service.
  Future<void> stop();

  /// Checks if the service is running.
  Future<bool> isRunning();

  /// Updates the notification content while the service is running.
  Future<void> updateNotification({
    required String notificationTitle,
    required String notificationBody,
  });
}
