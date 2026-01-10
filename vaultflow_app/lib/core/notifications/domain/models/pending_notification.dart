import 'dart:convert';

/// Represents a pending notification retrieved from the system.
///
/// This model provides structured access to notification data including
/// parsed payload metadata like `hasActions` for consistent behavior
/// when forcing execution.
class PendingNotification {
  final int id;
  final String title;
  final String body;
  final String? payload;
  final Map<String, dynamic>? parsedPayload;

  PendingNotification({
    required this.id,
    required this.title,
    required this.body,
    this.payload,
    this.parsedPayload,
  });

  /// Whether this notification was scheduled with actions.
  /// Read from payload metadata for consistent force-execution behavior.
  bool get hasActions => parsedPayload?['hasActions'] as bool? ?? false;

  /// The notification type from payload (e.g., 'shift_start_reminder', 'debug_scheduled')
  String? get type => parsedPayload?['type'] as String?;

  /// The scheduled time from payload
  DateTime? get scheduledAt {
    final scheduledStr = parsedPayload?['scheduledAt'] as String?;
    if (scheduledStr == null) return null;
    return DateTime.tryParse(scheduledStr);
  }

  /// Creates a PendingNotification from flutter_local_notifications data
  factory PendingNotification.fromPlatformData({
    required int id,
    required String? title,
    required String? body,
    required String? payload,
  }) {
    Map<String, dynamic>? parsedPayload;
    if (payload != null && payload.isNotEmpty) {
      try {
        parsedPayload = jsonDecode(payload) as Map<String, dynamic>;
      } catch (_) {
        // Invalid JSON, leave parsedPayload as null
      }
    }

    return PendingNotification(
      id: id,
      title: title ?? 'Notification $id',
      body: body ?? '',
      payload: payload,
      parsedPayload: parsedPayload,
    );
  }

  /// Converts to a Map for UI consumption
  Map<String, dynamic> toMap() => {
        'id': id,
        'title': title,
        'body': body,
        'payload': parsedPayload,
        'hasActions': hasActions,
        'type': type,
        'scheduledAt': scheduledAt?.toIso8601String(),
      };
}
