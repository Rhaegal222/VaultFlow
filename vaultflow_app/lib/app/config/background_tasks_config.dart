// lib/app/config/background_tasks_config.dart
// ============================================================================
// Background Tasks Configuration - Enable/Disable Default Tasks
// ============================================================================
//
// This file configures which background tasks run in the foreground service.
// Each task can be enabled/disabled independently. Tasks run in a single
// Isolate to optimize memory usage (Android best practice).
//
// HOW TO ADD A NEW TASK:
// 1. Add a flag here (e.g., `static const bool myTaskEnabled = true;`)
// 2. Register the task in `AppTaskBootstrap.registerTasks()`
// 3. Call it from `AppForegroundTaskHandler.onRepeatEvent()` if needed
//
// ============================================================================

import 'package:flutter/foundation.dart';

/// Configuration for background tasks running in the foreground service.
///
/// All tasks share the same Isolate and notification to minimize
/// resource usage following Android 14+ best practices.
class BackgroundTasksConfig {
  BackgroundTasksConfig._();

  // ===========================================================================
  // 📍 LOCATION TRACKING
  // ===========================================================================
  // Tracks device location at regular intervals and syncs to backend.
  // Useful for: delivery apps, field service, employee tracking.

  /// Enable location tracking in background.
  /// Requires: ACCESS_FINE_LOCATION, ACCESS_BACKGROUND_LOCATION permissions.
  static const bool locationTrackingEnabled = true;

  /// Location tracking interval in milliseconds.
  /// Debug: 2 minutes | Release: 15 minutes (battery efficient).
  static int get locationTrackingIntervalMs => kDebugMode ? 120000 : 900000;

  // ===========================================================================
  // 🔄 DATA SYNC
  // ===========================================================================
  // Syncs pending local changes to the server.
  // Useful for: offline-first apps, form submissions, upload queues.

  /// Enable periodic data synchronization.
  static const bool dataSyncEnabled = false;

  /// Data sync interval in milliseconds.
  /// Debug: 5 minutes | Release: 30 minutes.
  static int get dataSyncIntervalMs => kDebugMode ? 300000 : 1800000;

  // ===========================================================================
  // 🩺 HEALTH CHECK
  // ===========================================================================
  // Monitors app health: connectivity, battery, storage, etc.
  // Useful for: enterprise apps, monitoring dashboards.

  /// Enable periodic health check reporting.
  static const bool healthCheckEnabled = false;

  /// Health check interval in milliseconds.
  /// Debug: 1 minute | Release: 15 minutes.
  static int get healthCheckIntervalMs => kDebugMode ? 60000 : 900000;

  // ===========================================================================
  // 🗑️ CACHE CLEANUP
  // ===========================================================================
  // Cleans expired cache entries and temporary files.
  // Useful for: any app with local caching, image caching, etc.

  /// Enable periodic cache cleanup.
  static const bool cacheCleanupEnabled = false;

  /// Cache cleanup interval in milliseconds.
  /// Debug: 5 minutes | Release: 1 hour.
  static int get cacheCleanupIntervalMs => kDebugMode ? 300000 : 3600000;

  // ===========================================================================
  // 📤 UPLOAD QUEUE
  // ===========================================================================
  // Processes queued uploads (photos, documents, logs).
  // Useful for: photo upload apps, document management, log aggregation.

  /// Enable upload queue processing.
  static const bool uploadQueueEnabled = false;

  /// Upload queue check interval in milliseconds.
  /// Debug: 1 minute | Release: 5 minutes.
  static int get uploadQueueIntervalMs => kDebugMode ? 60000 : 300000;

  // ===========================================================================
  // 🔔 NOTIFICATION POLLING
  // ===========================================================================
  // Polls server for new notifications (fallback if push not available).
  // Useful for: apps without FCM, enterprise environments.

  /// Enable notification polling (alternative to push).
  static const bool notificationPollingEnabled = false;

  /// Notification polling interval in milliseconds.
  /// Debug: 30 seconds | Release: 5 minutes.
  static int get notificationPollingIntervalMs => kDebugMode ? 30000 : 300000;

  // ===========================================================================
  // ⏰ TASK EXECUTION HELPERS
  // ===========================================================================

  /// Returns the minimum interval among all enabled tasks.
  /// This determines the foreground service repeat interval.
  static int get minimumTaskIntervalMs {
    final intervals = <int>[];

    if (locationTrackingEnabled) intervals.add(locationTrackingIntervalMs);
    if (dataSyncEnabled) intervals.add(dataSyncIntervalMs);
    if (healthCheckEnabled) intervals.add(healthCheckIntervalMs);
    if (cacheCleanupEnabled) intervals.add(cacheCleanupIntervalMs);
    if (uploadQueueEnabled) intervals.add(uploadQueueIntervalMs);
    if (notificationPollingEnabled)
      intervals.add(notificationPollingIntervalMs);

    if (intervals.isEmpty) {
      // Default: 15 minutes if no tasks enabled
      return kDebugMode ? 120000 : 900000;
    }

    return intervals.reduce((a, b) => a < b ? a : b);
  }

  /// Returns true if any background task is enabled.
  static bool get anyTaskEnabled =>
      locationTrackingEnabled ||
      dataSyncEnabled ||
      healthCheckEnabled ||
      cacheCleanupEnabled ||
      uploadQueueEnabled ||
      notificationPollingEnabled;

  /// Returns list of enabled task names for debugging.
  static List<String> get enabledTaskNames {
    final tasks = <String>[];
    if (locationTrackingEnabled) tasks.add('location_tracking');
    if (dataSyncEnabled) tasks.add('data_sync');
    if (healthCheckEnabled) tasks.add('health_check');
    if (cacheCleanupEnabled) tasks.add('cache_cleanup');
    if (uploadQueueEnabled) tasks.add('upload_queue');
    if (notificationPollingEnabled) tasks.add('notification_polling');
    return tasks;
  }
}
