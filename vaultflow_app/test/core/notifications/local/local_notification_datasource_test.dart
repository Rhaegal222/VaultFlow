import 'package:flutter_test/flutter_test.dart';
import 'package:vaultflow_app/core/notifications/local/local_notification_datasource.dart';
import '../mocks/mock_flutter_local_notifications_plugin.dart';
import 'package:flutter/services.dart';
import 'package:timezone/data/latest.dart' as tz;
import 'package:timezone/timezone.dart' as tz;

void main() {
  late LocalNotificationDataSource dataSource;
  late MockFlutterLocalNotificationsPlugin mockPlugin;

  setUp(() {
    TestWidgetsFlutterBinding.ensureInitialized();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(
      const MethodChannel('flutter_timezone'),
      (MethodCall methodCall) async {
        if (methodCall.method == 'getLocalTimezone') {
          return 'UTC';
        }
        return null;
      },
    );
    tz.initializeTimeZones();
    mockPlugin = MockFlutterLocalNotificationsPlugin();
    dataSource = LocalNotificationDataSource(plugin: mockPlugin);
  });

  group('LocalNotificationDataSource', () {
    test('initialize should initialize the plugin', () async {
      await dataSource.initialize();
      expect(mockPlugin.initialized, true);
    });

    test('showNotification should call plugin.show', () async {
      await dataSource.showNotification(
        id: 1,
        title: 'Test Title',
        body: 'Test Body',
        payload: 'test_payload',
      );

      expect(mockPlugin.shownNotifications.length, 1);
      expect(mockPlugin.shownNotifications.first['id'], 1);
      expect(mockPlugin.shownNotifications.first['title'], 'Test Title');
      expect(mockPlugin.shownNotifications.first['body'], 'Test Body');
      expect(mockPlugin.shownNotifications.first['payload'], 'test_payload');
    });

    test('scheduleNotification should call plugin.zonedSchedule', () async {
      final scheduledDate =
          tz.TZDateTime.now(tz.local).add(const Duration(hours: 1));

      await dataSource.scheduleNotification(
        id: 2,
        title: 'Scheduled Title',
        body: 'Scheduled Body',
        scheduledDate: scheduledDate,
        payload: 'scheduled_payload',
      );

      expect(mockPlugin.scheduledNotifications.length, 1);
      expect(mockPlugin.scheduledNotifications.first['id'], 2);
      expect(
          mockPlugin.scheduledNotifications.first['title'], 'Scheduled Title');
      expect(mockPlugin.scheduledNotifications.first['payload'],
          'scheduled_payload');
    });

    test('cancelNotification should call plugin.cancel', () async {
      await dataSource.cancelNotification(1);
      expect(mockPlugin.cancelledNotifications.contains(1), true);
    });

    test('cancelAllNotifications should call plugin.cancelAll', () async {
      await dataSource.cancelAllNotifications();
      expect(mockPlugin.cancelledAll, true);
    });
  });
}
