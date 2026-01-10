import 'dart:io';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';

/// Repository interface for logging operations
abstract class LogRepository {
  /// Log a single entry
  Future<void> log(LogEntry entry);

  /// Get logs with optional filters
  Future<List<LogEntry>> getLogs({
    DateTime? from,
    LogLevel? minLevel,
    String? tag,
  });

  /// Clear old logs
  Future<void> clearLogs({Duration? olderThan});

  /// Export logs to a compressed file
  Future<File> exportLogs({bool compressed = true});

  /// Force flush of buffered logs
  Future<void> flush();
}

