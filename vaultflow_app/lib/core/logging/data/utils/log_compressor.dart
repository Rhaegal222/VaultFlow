import 'dart:convert';
import 'dart:io';
import 'package:archive/archive_io.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:path_provider/path_provider.dart';

/// Utility class for compressing logs for export
class LogCompressor {
  LogCompressor._();

  /// Compress a list of log entries into a gzip file
  static Future<File> compress(List<LogEntry> logs) async {
    // Convert logs to JSON
    final jsonString = jsonEncode(logs.map((e) => _logEntryToJson(e)).toList());
    final bytes = utf8.encode(jsonString);

    // Compress using GZip
    final compressed = const GZipEncoder().encode(bytes);

    // Write to temporary file
    final tempDir = await getTemporaryDirectory();
    final timestamp = DateTime.now().millisecondsSinceEpoch;
    final file = File('${tempDir.path}/logs_$timestamp.json.gz');

    await file.writeAsBytes(compressed);

    return file;
  }

  /// Compress logs as ZIP archive
  static Future<File> compressAsZip(List<LogEntry> logs) async {
    final jsonString = jsonEncode(logs.map((e) => _logEntryToJson(e)).toList());

    // Create archive
    final archive = Archive();
    final timestamp = DateTime.now().millisecondsSinceEpoch;
    archive.addFile(ArchiveFile(
      'logs_$timestamp.json',
      jsonString.length,
      utf8.encode(jsonString),
    ));

    // Encode to ZIP
    final zipData = ZipEncoder().encode(archive);

    // Write to file
    final tempDir = await getTemporaryDirectory();
    final file = File('${tempDir.path}/logs_$timestamp.zip');
    await file.writeAsBytes(zipData);

    return file;
  }

  static Map<String, dynamic> _logEntryToJson(LogEntry entry) {
    return {
      'id': entry.id,
      'message': entry.message,
      'level': entry.level.name,
      'tag': entry.tag,
      'timestamp': entry.timestamp.toIso8601String(),
      'error': entry.error?.toString(),
      'stackTrace': entry.stackTrace?.toString(),
      'data': entry.data,
    };
  }
}

