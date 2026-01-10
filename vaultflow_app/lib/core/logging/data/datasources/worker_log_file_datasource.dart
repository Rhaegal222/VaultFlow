import 'dart:io';
import 'package:path_provider/path_provider.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';

/// File-based implementation of [WorkerLogService].
///
/// Writes worker logs to the application documents directory with
/// separate files for each worker to facilitate debugging and monitoring.
class WorkerLogFileDataSource implements WorkerLogService {
  static const String _fileName = 'worker_debug.log';

  Future<String> get _localPath async {
    final directory = await getApplicationDocumentsDirectory();
    return directory.path;
  }

  Future<File> get _localFile async {
    final path = await _localPath;
    return File('$path/$_fileName');
  }

  /// Get file for a specific worker
  Future<File> _getWorkerFile(String workerKey) async {
    final path = await _localPath;
    return File('$path/worker_$workerKey.log');
  }

  @override
  Future<void> log(String message) async {
    try {
      final file = await _localFile;
      final timestamp = DateTime.now().toIso8601String();
      await file.writeAsString('[$timestamp] $message\n',
          mode: FileMode.append);
      // Also print to console for dev visibility in IDE
      // ignore: avoid_print
      print('[WorkerLog] $message');
    } catch (e) {
      // ignore: avoid_print
      print('Error writing to worker log: $e');
    }
  }

  @override
  Future<List<LogEntry>> readLogs() async {
    return [];
  }

  @override
  Future<void> clearLogs() async {
    try {
      final file = await _localFile;
      if (await file.exists()) {
        await file.delete();
      }
    } catch (e) {
      // ignore: avoid_print
      print('Error clearing logs: $e');
    }
  }

  @override
  Future<List<LogEntry>> readLogsForWorker(String workerKey) async {
    return [];
  }

  @override
  Future<void> clearLogsForWorker(String workerKey) async {
    try {
      final file = await _getWorkerFile(workerKey);
      if (await file.exists()) {
        await file.delete();
      }
    } catch (e) {
      // ignore: avoid_print
      print('Error clearing logs for $workerKey: $e');
    }
  }

  @override
  Future<void> logForWorker(String workerKey, String message) async {
    try {
      final file = await _getWorkerFile(workerKey);
      final timestamp = DateTime.now().toIso8601String();
      await file.writeAsString('[$timestamp] $message\n',
          mode: FileMode.append);
      // Also print to console for dev visibility in IDE
      // ignore: avoid_print
      print('[WorkerLog:$workerKey] $message');
    } catch (e) {
      // ignore: avoid_print
      print('Error writing to worker log for $workerKey: $e');
    }
  }
}

