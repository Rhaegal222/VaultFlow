// ignore_for_file: one_member_abstracts

/// Service for managing foreground tasks.
abstract class ForegroundService {
  /// Sets the global entry point for the foreground task.
  void setEntryPoint(Function entryPoint);

  /// Initializes the service with channel configuration.
  Future<void> initialize({
    required String channelId,
    required String channelName,
    String? channelDescription,
    String? iconName,
    List<String>? buttons,
  });

  /// Starts the foreground service.
  Future<void> start({
    required String notificationTitle,
    required String notificationBody,
  });

  /// Stops the foreground service.
  Future<void> stop();

  /// Checks if the service is running.
  Future<bool> isRunning();

  /// Updates the notification content.
  Future<void> updateNotification({
    required String notificationTitle,
    required String notificationBody,
  });
}
