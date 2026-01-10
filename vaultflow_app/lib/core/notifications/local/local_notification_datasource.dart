import 'dart:async';
import 'dart:convert';

import 'package:dartz/dartz.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart'
    as fln;
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/notification_config.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:timezone/data/latest.dart' as tz;
import 'package:timezone/timezone.dart' as tz;
import 'package:flutter_timezone/flutter_timezone.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_action.dart';
import 'package:vaultflow_app/core/notifications/domain/models/pending_notification.dart';

class LocalNotificationDataSource implements NotificationPort {
  final fln.FlutterLocalNotificationsPlugin _plugin;

  LocalNotificationDataSource({fln.FlutterLocalNotificationsPlugin? plugin})
      : _plugin = plugin ?? fln.FlutterLocalNotificationsPlugin();

  final StreamController<String?> _notificationTapController =
      StreamController<String?>.broadcast();

  @override
  Stream<String?> get onNotificationTap => _notificationTapController.stream;

  Future<void> initialize() async {
    tz.initializeTimeZones();
    final timeZoneName = await FlutterTimezone.getLocalTimezone();
    debugPrint(
        '[LocalNotificationDataSource] Detected Timezone: $timeZoneName');

    try {
      tz.setLocalLocation(tz.getLocation(timeZoneName.toString()));
      debugPrint(
          '[LocalNotificationDataSource] tz.local set to: ${tz.local.name}');
    } catch (e) {
      debugPrint(
          '[LocalNotificationDataSource] Failed to set location from $timeZoneName. Fallback to UTC or existing. Error: $e');
    }

    const androidSettings =
        fln.AndroidInitializationSettings('@mipmap/ic_launcher');
    const iosSettings = fln.DarwinInitializationSettings(
      requestAlertPermission: true,
      requestBadgePermission: true,
      requestSoundPermission: true,
    );

    const settings = fln.InitializationSettings(
      android: androidSettings,
      iOS: iosSettings,
    );

    await _plugin.initialize(
      settings,
      onDidReceiveNotificationResponse: (response) {
        debugPrint(
            '[LocalNotificationDataSource] Notification tapped with payload: ${response.payload}');

        // Handle action buttons
        if (response.actionId != null) {
          debugPrint(
              '[LocalNotificationDataSource] Action tapped: ${response.actionId}');
          // We can append actionId to payload or handle separately.
          // For now, let's treat it as a tap with a specific payload format if needed,
          // or just assume the payload contains enough info.
          // Actually, usually we route based on payload.
          // If actionId is present, we might want to pass it.
          // But the port returns Stream<String?>.
          // Let's pass "ACTION:<actionId>:<payload>" or similar if we want to differentiate?
          // Or simpler: just pass the payload.
          // The user wants "Avvia" / "Termina". These likely trigger API calls.
          // If the app opens, we can read the payload/action.
        }

        _notificationTapController.add(response.payload);
      },
    );

    final androidPlugin = _plugin.resolvePlatformSpecificImplementation<
        fln.AndroidFlutterLocalNotificationsPlugin>();

    if (androidPlugin != null) {
      await androidPlugin.createNotificationChannel(
        const fln.AndroidNotificationChannel(
          NotificationConfig.defaultChannelId,
          NotificationConfig.defaultChannelName,
          description: NotificationConfig.defaultChannelDescription,
          importance: fln.Importance.high,
        ),
      );
      await androidPlugin.createNotificationChannel(
        const fln.AndroidNotificationChannel(
          NotificationConfig.urgentChannelId,
          NotificationConfig.urgentChannelName,
          description: NotificationConfig.urgentChannelDescription,
          importance: fln.Importance.high,
        ),
      );

      // Explicitly request notification permissions on Android 13+
      await androidPlugin.requestNotificationsPermission();
    }
  }

  List<fln.AndroidNotificationAction>? _mapActions(
      List<NotificationAction>? actions) {
    if (actions == null) return null;
    return actions
        .map((a) => fln.AndroidNotificationAction(
              a.id,
              a.title,
              showsUserInterface: a.showsUserInterface,
              cancelNotification: a.cancelNotification,
            ))
        .toList();
  }

  @override
  Future<Either<Failure, void>> showNotification({
    required int id,
    required String title,
    required String body,
    String? payload,
    String? subText,
    List<NotificationAction>? actions,
  }) async {
    try {
      final androidDetails = fln.AndroidNotificationDetails(
        NotificationConfig.defaultChannelId,
        NotificationConfig.defaultChannelName,
        channelDescription: NotificationConfig.defaultChannelDescription,
        importance: fln.Importance.high,
        priority: fln.Priority.high,
        icon: '@mipmap/ic_notification',
        subText: subText,
        actions: _mapActions(actions),
        category: fln.AndroidNotificationCategory.reminder,
        styleInformation: fln.BigTextStyleInformation(body),
      );
      const iosDetails = fln.DarwinNotificationDetails(
        presentAlert: true,
        presentBadge: true,
        presentSound: true,
      );
      final details =
          fln.NotificationDetails(android: androidDetails, iOS: iosDetails);

      await _plugin.show(id, title, body, details, payload: payload);
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to show notification: $e'));
    }
  }

  @override
  Future<Either<Failure, void>> scheduleNotification({
    required int id,
    required String title,
    required String body,
    required DateTime scheduledDate,
    String? payload,
    String? subText,
    List<NotificationAction>? actions,
    bool replaceExisting = true,
  }) async {
    try {
      // Auto-cancel existing notification with same ID if replaceExisting is true
      if (replaceExisting) {
        await _plugin.cancel(id);
      }

      // Auto-inject hasActions metadata into payload so it can be retrieved later
      // This is necessary because flutter_local_notifications doesn't preserve actions
      // in pendingNotificationRequests(), but we need this info for force-execution
      String? enrichedPayload = payload;
      if (payload != null) {
        try {
          final payloadMap = jsonDecode(payload) as Map<String, dynamic>;
          payloadMap['hasActions'] = actions != null && actions.isNotEmpty;
          enrichedPayload = jsonEncode(payloadMap);
        } catch (_) {
          // If payload isn't valid JSON, wrap it
          enrichedPayload = jsonEncode({
            'raw': payload,
            'hasActions': actions != null && actions.isNotEmpty,
          });
        }
      } else if (actions != null && actions.isNotEmpty) {
        // No payload provided but has actions - create minimal payload
        enrichedPayload = jsonEncode({'hasActions': true});
      }

      final androidDetails = fln.AndroidNotificationDetails(
        NotificationConfig.defaultChannelId,
        NotificationConfig.defaultChannelName,
        channelDescription: NotificationConfig.defaultChannelDescription,
        importance: fln.Importance.high,
        priority: fln.Priority.high,
        icon: '@mipmap/ic_notification',
        subText: subText,
        actions: _mapActions(actions),
        category: fln.AndroidNotificationCategory.reminder,
        styleInformation: fln.BigTextStyleInformation(body),
      );
      const iosDetails = fln.DarwinNotificationDetails(
        presentAlert: true,
        presentBadge: true,
        presentSound: true,
      );
      final details =
          fln.NotificationDetails(android: androidDetails, iOS: iosDetails);

      // Convert to TZDateTime using local timezone (not UTC!)
      // The scheduledDate is already in local time, we just need to wrap it in TZDateTime
      final scheduledDateLocal = tz.TZDateTime.from(scheduledDate, tz.local);
      debugPrint(
          '[LocalNotificationDataSource] Scheduling notification ID $id for $scheduledDate -> $scheduledDateLocal (Local TZ)');

      final now = tz.TZDateTime.now(tz.local);

      // Extract notification type from payload for type-specific expiry tolerance
      String? notificationType;
      if (enrichedPayload != null) {
        try {
          final payloadMap =
              jsonDecode(enrichedPayload) as Map<String, dynamic>;
          notificationType = payloadMap['type'] as String?;
        } catch (_) {
          // Ignore parse errors
        }
      }

      // Apply type-specific expiry tolerance
      // This prevents stale reminders from being delivered late
      final expiryTolerance =
          NotificationConfig.getExpiryToleranceForType(notificationType);
      final expiryThreshold = now.subtract(expiryTolerance);
      if (scheduledDateLocal.isBefore(expiryThreshold)) {
        debugPrint(
            '[LocalNotificationDataSource] Notification ID $id (type: $notificationType) has expired. '
            'Scheduled: $scheduledDateLocal, Threshold: $expiryThreshold (tolerance: ${expiryTolerance.inMinutes}min). Skipping.');
        return const Right(null);
      }

      // Try exact alarm first for best timing precision (important for Samsung/OneUI)
      // Falls back to inexact if exact alarm permission is not granted
      fln.AndroidScheduleMode scheduleMode =
          fln.AndroidScheduleMode.exactAllowWhileIdle;

      // Check if exact alarm permission is granted (Android 12+)
      final androidPlugin = _plugin.resolvePlatformSpecificImplementation<
          fln.AndroidFlutterLocalNotificationsPlugin>();
      if (androidPlugin != null) {
        final hasExactAlarmPermission =
            await androidPlugin.canScheduleExactNotifications();
        if (hasExactAlarmPermission != true) {
          debugPrint(
              '[LocalNotificationDataSource] Exact alarm permission not granted, using inexact scheduling');
          scheduleMode = fln.AndroidScheduleMode.inexactAllowWhileIdle;
        } else {
          debugPrint(
              '[LocalNotificationDataSource] Using exact alarm scheduling for precise timing');
        }
      }

      await _plugin.zonedSchedule(
        id,
        title,
        body,
        scheduledDateLocal,
        details,
        androidScheduleMode: scheduleMode,
        payload: enrichedPayload,
      );
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to schedule notification: $e'));
    }
  }

  @override
  Future<Either<Failure, void>> cancelNotification(int id) async {
    try {
      await _plugin.cancel(id);
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to cancel notification: $e'));
    }
  }

  @override
  Future<Either<Failure, void>> cancelAllNotifications() async {
    try {
      await _plugin.cancelAll();
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to cancel all notifications: $e'));
    }
  }

  @override
  Future<Either<Failure, List<PendingNotification>>>
      getPendingNotifications() async {
    try {
      final pendingNotificationRequests =
          await fln.FlutterLocalNotificationsPlugin()
              .pendingNotificationRequests();
      return Right(pendingNotificationRequests
          .map((e) => PendingNotification.fromPlatformData(
                id: e.id,
                title: e.title,
                body: e.body,
                payload: e.payload,
              ))
          .toList());
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> cancelNotificationsByType(
      String typePattern) async {
    try {
      final pendingNotificationRequests =
          await _plugin.pendingNotificationRequests();

      // Convert glob pattern to regex: 'shift_*' -> 'shift_.*'
      final regexPattern =
          typePattern.replaceAll('*', '.*').replaceAll('?', '.');
      final regex = RegExp('^$regexPattern\$');

      for (final notification in pendingNotificationRequests) {
        try {
          if (notification.payload != null) {
            final payloadMap =
                jsonDecode(notification.payload!) as Map<String, dynamic>;
            final type = payloadMap['type'] as String?;
            if (type != null && regex.hasMatch(type)) {
              await _plugin.cancel(notification.id);
              debugPrint(
                  '[LocalNotificationDataSource] Cancelled notification ID: ${notification.id} (type: $type)');
            }
          }
        } catch (_) {
          // Invalid payload, skip
        }
      }
      return const Right(null);
    } catch (e) {
      debugPrint(
          '[LocalNotificationDataSource] Failed to cancel notifications by type: $e');
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> cancelAllShiftReminders() async {
    // Delegate to the new type-based cancellation
    return cancelNotificationsByType('shift_*');
  }

  // Not strictly an override from interface, but a debug helper
  Future<bool?> checkExactAlarmPermission() async {
    final androidPlugin = _plugin.resolvePlatformSpecificImplementation<
        fln.AndroidFlutterLocalNotificationsPlugin>();
    if (androidPlugin == null) return false;
    return await androidPlugin.requestExactAlarmsPermission();
  }

  Future<void> requestExactAlarmPermission() async {
    final androidPlugin = _plugin.resolvePlatformSpecificImplementation<
        fln.AndroidFlutterLocalNotificationsPlugin>();
    if (androidPlugin != null) {
      await androidPlugin.requestExactAlarmsPermission();
    }
  }

  String getCurrentTimezone() {
    return tz.local.name;
  }
}

