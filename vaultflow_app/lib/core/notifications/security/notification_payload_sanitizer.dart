import 'package:vaultflow_app/core/notifications/domain/models/notification_payload.dart';

class NotificationPayloadSanitizer {
  /// Removes sensitive data from payload before logging or processing if needed.
  /// Returns a sanitized copy of the payload.
  static NotificationPayload sanitize(NotificationPayload payload) {
    final sanitizedData = Map<String, dynamic>.from(payload.data);
    
    // Remove known sensitive keys
    sanitizedData.removeWhere((key, value) => _isSensitiveKey(key));
    
    // Mask body if it might contain PII (simplified logic)
    // In a real app, we might not log body at all.
    
    return NotificationPayload(
      id: payload.id,
      type: payload.type,
      title: payload.title, // Titles are usually safe-ish, but be careful
      body: '<REDACTED>', // Redact body for safety in logs
      route: payload.route,
      data: sanitizedData,
      imageUrl: payload.imageUrl,
      groupKey: payload.groupKey,
      actions: payload.actions,
      metadata: payload.metadata,
    );
  }

  static bool _isSensitiveKey(String key) {
    final lower = key.toLowerCase();
    return lower.contains('password') ||
        lower.contains('token') ||
        lower.contains('auth') ||
        lower.contains('secret') ||
        lower.contains('credit_card') ||
        lower.contains('ssn');
  }
}

