import 'package:flutter/foundation.dart';
import 'package:flutter_foreground_task/flutter_foreground_task.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/core/tasks/domain/services/foreground_service.dart';

// ============================================================================
// FOREGROUND SERVICE - GENERIC MULTI-TASK COORDINATOR
// ============================================================================
//
// This service implements a SINGLE foreground service that can coordinate
// multiple background tasks (location tracking, sync, uploads, etc.)
//
// ANDROID BEST PRACTICES (API 34+):
// - Single foreground service with persistent notification
// - Multiple logical tasks run within the same Isolate
// - Saves RAM (~30-50MB per Isolate avoided)
// - Better UX (single notification instead of multiple)
//
// TASK INTERVAL CONFIGURATION:
// Configure the interval based on your primary use case:
// - Location tracking: 1-60 minutes
// - Data sync: 15-60 minutes
// - Health monitoring: 30 seconds - 5 minutes
// ============================================================================

/// Default task interval in milliseconds
/// Debug: 2 minutes (120000ms) for testing
/// Release: 15 minutes (900000ms) for battery efficiency
const int _defaultTaskIntervalMs = kDebugMode ? 120000 : 900000;

/// Foreground service implementation using flutter_foreground_task.
///
/// Designed as a generic multi-task coordinator that runs a single Android
/// foreground service. The entry point callback can dispatch to multiple
/// logical tasks based on application needs.
class ForegroundServiceImpl implements ForegroundService {
  ForegroundServiceImpl();

  Function? _entryPoint;
  List<String>? _buttons;

  @override
  void setEntryPoint(Function entryPoint) {
    _entryPoint = entryPoint;
  }

  @override
  Future<void> initialize({
    required String channelId,
    required String channelName,
    String? channelDescription,
    String? iconName,
    List<String>? buttons,
    int? taskIntervalMs,
    bool autoRunOnBoot = false,
  }) async {
    _buttons = buttons;

    final interval = taskIntervalMs ?? _defaultTaskIntervalMs;

    FlutterForegroundTask.init(
      androidNotificationOptions: AndroidNotificationOptions(
        channelId: channelId,
        channelName: channelName,
        channelDescription: channelDescription,
        channelImportance: NotificationChannelImportance.HIGH,
        priority: NotificationPriority.HIGH,
      ),
      iosNotificationOptions: const IOSNotificationOptions(
        showNotification: true,
        playSound: false,
      ),
      foregroundTaskOptions: ForegroundTaskOptions(
        // Repeating task - interval configurable based on use case
        eventAction: ForegroundTaskEventAction.repeat(interval),
        autoRunOnBoot: autoRunOnBoot,
        allowWakeLock: true,
        allowWifiLock: true,
      ),
    );
  }

  @override
  Future<void> start({
    required String notificationTitle,
    required String notificationBody,
  }) async {
    if (_entryPoint == null) {
      throw Exception(
          'ForegroundService entry point not set. Call setEntryPoint() first.');
    }

    // Always stop first if running, then start fresh to ensure buttons are configured
    if (await FlutterForegroundTask.isRunningService) {
      await FlutterForegroundTask.stopService();
      // Small delay to ensure service is fully stopped
      await Future.delayed(const Duration(milliseconds: 100));
    }

    await FlutterForegroundTask.startService(
      notificationTitle: notificationTitle,
      notificationText: notificationBody,
      notificationIcon: NotificationIcon(
        metaDataName: AppConfig.notificationMetaDataName,
      ),
      callback: _entryPoint!,
      notificationButtons: _buttons
          ?.map((text) => NotificationButton(
                id: text,
                text: text,
              ))
          .toList(),
    );
  }

  @override
  Future<void> stop() async {
    if (await FlutterForegroundTask.isRunningService) {
      await FlutterForegroundTask.stopService();
    }
  }

  @override
  Future<bool> isRunning() async {
    return await FlutterForegroundTask.isRunningService;
  }

  @override
  Future<void> updateNotification({
    required String notificationTitle,
    required String notificationBody,
  }) async {
    await FlutterForegroundTask.updateService(
      notificationTitle: notificationTitle,
      notificationText: notificationBody,
    );
  }
}
