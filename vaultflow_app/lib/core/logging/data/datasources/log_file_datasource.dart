import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:path_provider/path_provider.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';

class LogFileDataSource {
  final String _directoryName;
  final int _maxFileSizeBytes;
  final int _maxFiles;

  LogFileDataSource({
    String directoryName = 'logs',
    int maxFileSizeBytes = 5 * 1024 * 1024, // 5MB
    int maxFiles = 5,
  })  : _directoryName = directoryName,
        _maxFileSizeBytes = maxFileSizeBytes,
        _maxFiles = maxFiles;

  Future<void> appendBatch(List<LogEntry> entries) async {
    if (entries.isEmpty) return;

    try {
      final file = await _getCurrentLogFile();
      final sink = file.openWrite(mode: FileMode.append);

      for (final entry in entries) {
        final line = _formatEntry(entry);
        sink.writeln(line);
      }

      await sink.flush();
      await sink.close();

      await _checkRotation(file);
    } catch (e) {
      // Fallback to console if file write fails
      debugPrint('LogFileDataSource Error: $e');
    }
  }

  Future<File> _getCurrentLogFile() async {
    final dir = await _getLogDirectory();
    // Always write to 'current.log'. Rotation moves this to 'archive_timestamp.log'
    return File('${dir.path}/current.log');
  }

  Future<Directory> _getLogDirectory() async {
    final appDir = await getApplicationDocumentsDirectory();
    final logDir = Directory('${appDir.path}/$_directoryName');
    if (!await logDir.exists()) {
      await logDir.create(recursive: true);
    }
    return logDir;
  }

  String _formatEntry(LogEntry entry) {
    // JSON Lines format for easy parsing
    final map = {
      'timestamp': entry.timestamp.toIso8601String(),
      'level': entry.level.name,
      'message': entry.message,
      'origin': entry.origin.name,
      if (entry.workerName != null) 'workerName': entry.workerName,
      if (entry.category != null) 'category': entry.category,
      if (entry.loggerName != null) 'loggerName': entry.loggerName,
      if (entry.error != null) 'error': entry.error.toString(),
      if (entry.stackTrace != null) 'stackTrace': entry.stackTrace.toString(),
      if (entry.data != null) 'data': entry.data,
      if (entry.correlationId != null) 'correlationId': entry.correlationId,
    };
    return jsonEncode(map);
  }

  Future<void> _checkRotation(File file) async {
    if (await file.length() > _maxFileSizeBytes) {
      await _rotate(file);
    }
  }

  Future<void> _rotate(File currentFile) async {
    final dir = currentFile.parent;
    final timestamp = DateTime.now().toIso8601String().replaceAll(':', '-');
    final archiveFile = File('${dir.path}/log_$timestamp.log');

    await currentFile.rename(archiveFile.path);
    await _pruneOldFiles(dir);
  }

  Future<void> _pruneOldFiles(Directory dir) async {
    final files = dir.listSync().whereType<File>().toList();
    // Sort by modification time (oldest first)
    files.sort((a, b) => a.lastModifiedSync().compareTo(b.lastModifiedSync()));

    while (files.length > _maxFiles) {
      final fileToDelete = files.removeAt(0); // Remove oldest
      try {
        await fileToDelete.delete();
      } catch (_) {}
    }
  }

  /// Read all logs from all files (for export/debug)
  Future<List<String>> readAllLogs() async {
    final dir = await _getLogDirectory();
    final files = dir.listSync().whereType<File>().toList();
    // Sort by modification time (newest last)
    files.sort((a, b) => a.lastModifiedSync().compareTo(b.lastModifiedSync()));

    final allLines = <String>[];
    for (final file in files) {
      if (await file.exists()) {
        allLines.addAll(await file.readAsLines());
      }
    }
    return allLines;
  }
}

