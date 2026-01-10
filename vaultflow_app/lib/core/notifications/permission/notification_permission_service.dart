import 'package:permission_handler/permission_handler.dart';

class NotificationPermissionService {
  Future<PermissionStatus> get status => Permission.notification.status;

  Future<PermissionStatus> requestPermission() async {
    return await Permission.notification.request();
  }

  Future<PermissionStatus> requestExactAlarmPermission() async {
    // On Android 12+ (API 31+), we need to check/request SCHEDULE_EXACT_ALARM
    // This permission is usually granted by default but can be revoked by user/system
    if (await Permission.scheduleExactAlarm.isDenied) {
      return await Permission.scheduleExactAlarm.request();
    }
    return Permission.scheduleExactAlarm.status;
  }

  Future<bool> openSettings() async {
    return await openAppSettings();
  }
}
