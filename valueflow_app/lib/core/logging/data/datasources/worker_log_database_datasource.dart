import 'dart:convert';
import 'package:vaultflow/core/logging/data/local/daos/log_dao.dart';
import 'package:vaultflow/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow/core/logging/domain/services/worker_log_service.dart';

/// Database-based implementation of [WorkerLogService].
///
/// Writes worker logs to the application database (logs_table)
/// instead of files, enabling better concurrency handling and query capabilities.
class WorkerLogDatabaseDataSource implements WorkerLogService {
  final LogDao? _logDao;

  WorkerLogDatabaseDataSource(this._logDao);

  @override
  Future<void> log(String message) async {
    try {
      if (_logDao == null) return;
      final entry = _parseLogEntry(
        message: message,
        category: 'general',
      );
      await _logDao.insertLog(entry);
    } catch (e) {
      // ignore: avoid_print
      print('Error writing to worker log DB: $e');
    }
  }

  @override
  Future<void> logForWorker(String workerKey, String message) async {
    try {
      if (_logDao == null) return;
      final entry = _parseLogEntry(
        message: message,
        category: 'worker',
        workerKey: workerKey,
      );
      await _logDao.insertLog(entry);
    } catch (e) {
      // ignore: avoid_print
      print('Error writing to worker log DB for $workerKey: $e');
    }
  }

  /// Parses raw message to extract structured data and determine log level.
  LogEntry _parseLogEntry({
    required String message,
    required String category,
    String? workerKey,
  }) {
    // 1. Determine Level
    final lowerMsg = message.toLowerCase();

    LogLevel level;
    if (lowerMsg.contains('error') ||
        lowerMsg.contains('exception') ||
        lowerMsg.contains('fail')) {
      level = LogLevel.error;
    } else if (lowerMsg.contains('stop') || lowerMsg.contains('stopping')) {
      level = LogLevel.warning;
    } else if (message.contains('Request') ||
        message.contains('Response') ||
        message.contains('HTTP')) {
      level = LogLevel.info;
    } else {
      level = LogLevel.debug;
    }

    // 2. Extract Data (JSON)
    Map<String, dynamic>? data;
    String cleanMessage = message;

    try {
      // Simple heuristic: Look for valid JSON start/end
      final jsonStart = message.indexOf('{');
      final listStart = message.indexOf('[');

      int? startIdx;
      if (jsonStart != -1 && listStart != -1) {
        startIdx = jsonStart < listStart ? jsonStart : listStart;
      } else if (jsonStart != -1) {
        startIdx = jsonStart;
      } else if (listStart != -1) {
        startIdx = listStart;
      }

      if (startIdx != null) {
        final jsonString = message.substring(startIdx);
        // Try decoding
        final decoded = jsonDecode(jsonString);

        if (decoded is Map<String, dynamic>) {
          data = decoded;
        } else if (decoded is List) {
          data = {'list': decoded};
        }

        // If successful, trim the JSON from the main message to keep it clean
        // But keep a hint if the message becomes empty
        cleanMessage = message.substring(0, startIdx).trim();
        if (cleanMessage.isEmpty) {
          cleanMessage = 'JSON Data';
        }
        // Remove trailing colons/dashes often found before JSON
        if (cleanMessage.endsWith(':') || cleanMessage.endsWith('-')) {
          cleanMessage =
              cleanMessage.substring(0, cleanMessage.length - 1).trim();
        }
      }
    } catch (_) {
      // Parsing failed, keep original message and null data
      data = null;
    }

    return LogEntry(
      message: cleanMessage,
      level: level,
      timestamp: DateTime.now(),
      origin: LogOrigin.worker,
      category: category,
      workerName: workerKey,
      data: data,
    );
  }

  @override
  Future<List<LogEntry>> readLogs() async {
    try {
      if (_logDao == null) return [];
      // Fetch all logs with origin 'worker'
      return await _logDao.getLogsByOrigin(LogOrigin.worker);
    } catch (e) {
      // ignore: avoid_print
      print('Error reading logs from DB: $e');
      return [];
    }
  }

  @override
  Future<List<LogEntry>> readLogsForWorker(String workerKey) async {
    try {
      if (_logDao == null) return [];
      return await _logDao.getLogsByWorker(workerKey);
    } catch (e) {
      // ignore: avoid_print
      print('Error reading logs for $workerKey from DB: $e');
      return [];
    }
  }

  @override
  Future<void> clearLogs() async {
    try {
      if (_logDao == null) return;
      await _logDao.deleteLogsByOrigin(LogOrigin.worker);
    } catch (e) {
      // ignore: avoid_print
      print('Error clearing logs from DB: $e');
    }
  }

  @override
  Future<void> clearLogsForWorker(String workerKey) async {
    try {
      if (_logDao == null) return;
      await _logDao.deleteLogsByWorker(workerKey);
    } catch (e) {
      // ignore: avoid_print
      print('Error clearing logs for $workerKey from DB: $e');
    }
  }
}
