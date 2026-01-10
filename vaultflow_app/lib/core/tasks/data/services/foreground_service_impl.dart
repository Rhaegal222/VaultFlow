import 'package:flutter/foundation.dart';
import 'package:flutter_foreground_task/flutter_foreground_task.dart';
import 'package:vaultflow_app/core/tasks/domain/services/foreground_service.dart';

/// GPS tracking interval: 2 minutes in debug, 1 hour in production
const int _gpsIntervalMs = kDebugMode ? 120000 : 3600000;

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
  }) async {
    _buttons = buttons;
    // Note: iconName is currently unused - Android uses app launcher icon by default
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
        // GPS tracking: 2 min (debug) / 1 hour (prod)
        // Runs in foreground service - won't be killed by Samsung/OEM optimizations
        eventAction: ForegroundTaskEventAction.repeat(_gpsIntervalMs),
        autoRunOnBoot: false,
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
      notificationIcon: const NotificationIcon(
        metaDataName: 'com.vaultflow.app.service.NOTIFICATION_ICON',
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
