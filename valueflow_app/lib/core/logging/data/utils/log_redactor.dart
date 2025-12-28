/// Utility class for redacting sensitive data from logs
class LogRedactor {
  LogRedactor._();

  /// Redacts sensitive values from a map based on key names
  static Map<String, dynamic>? redact(Map<String, dynamic>? data) {
    if (data == null) return null;

    return data.map((key, value) {
      final lowerKey = key.toLowerCase();

      // Check if key matches any sensitive pattern
      final isSensitive = _sensitiveKeyPatterns
          .any((pattern) => lowerKey.contains(pattern.toLowerCase()));

      if (isSensitive) {
        return MapEntry(key, '***');
      }

      // Recursively redact nested maps
      if (value is Map<String, dynamic>) {
        return MapEntry(key, redact(value));
      }

      // Recursively redact lists of maps
      if (value is List) {
        final redactedList = value.map((item) {
          if (item is Map<String, dynamic>) {
            return redact(item);
          }
          return item;
        }).toList();
        return MapEntry(key, redactedList);
      }

      return MapEntry(key, value);
    });
  }

  static const List<String> _sensitiveKeyPatterns = [
    'password',
    'token',
    'auth',
    'authorization',
    'credit_card',
    'email',
    'phone',
    'ssn',
    'api_key',
    'secret',
    'private',
  ];
}
