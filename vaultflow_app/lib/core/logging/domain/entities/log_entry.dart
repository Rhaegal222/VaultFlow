import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';

class LogEntry {
  final int? id;
  final String message;
  final LogLevel level;
  final String?
      tag; // Kept for backward compatibility, can be mapped to loggerName or category
  final DateTime timestamp;
  final Object? error;
  final StackTrace? stackTrace;
  final Map<String, dynamic>? data;

  // New fields for V3
  final String? loggerName;
  final String? category;
  final LogOrigin origin;
  final String? workerName;
  final String? correlationId;

  const LogEntry({
    this.id,
    required this.message,
    required this.level,
    this.tag,
    required this.timestamp,
    this.error,
    this.stackTrace,
    this.data,
    this.loggerName,
    this.category,
    this.origin = LogOrigin.app,
    this.workerName,
    this.correlationId,
  });

  @override
  String toString() {
    return 'LogEntry(timestamp: $timestamp, level: $level, origin: $origin, message: $message, error: $error)';
  }
}

