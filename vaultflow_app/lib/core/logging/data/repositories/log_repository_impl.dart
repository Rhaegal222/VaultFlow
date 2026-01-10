import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/logging/data/local/daos/log_dao.dart';
import 'package:vaultflow_app/core/logging/data/utils/log_buffer.dart';
import 'package:vaultflow_app/core/logging/data/utils/log_compressor.dart';
import 'package:vaultflow_app/core/logging/data/utils/log_redactor.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_routing_repository.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_console_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_file_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_remote_datasource.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';

import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';

/// Repository implementation for logging with privacy, performance, and multi-sink support
class LogRepositoryImpl implements LogRepository {
  final LogDao? _dao; // Nullable for fallback
  final LogBuffer _buffer;
  final LogRoutingRepository _routingRepository;
  final LogConsoleDataSource _consoleDataSource;
  final LogFileDataSource _fileDataSource;
  final LogRemoteDataSource _remoteDataSource;
  final WorkerLogService? _workerDelegate; // Delegate for worker isolation

  final String? _defaultWorkerName;
  final LogOrigin? _defaultOrigin;

  LogRepositoryImpl({
    LogDao? dao,
    required LogBuffer buffer,
    required LogRoutingRepository routingRepository,
    required LogConsoleDataSource consoleDataSource,
    required LogFileDataSource fileDataSource,
    required LogRemoteDataSource remoteDataSource,
    WorkerLogService? workerDelegate,
    String? defaultWorkerName,
    LogOrigin? defaultOrigin,
  })  : _dao = dao,
        _buffer = buffer,
        _routingRepository = routingRepository,
        _consoleDataSource = consoleDataSource,
        _fileDataSource = fileDataSource,
        _remoteDataSource = remoteDataSource,
        _workerDelegate = workerDelegate,
        _defaultWorkerName = defaultWorkerName,
        _defaultOrigin = defaultOrigin;

  @override
  Future<void> log(LogEntry entry) async {
    try {
      // Apply defaults if missing
      final effectiveEntry = LogEntry(
        id: entry.id,
        message: entry.message,
        level: entry.level,
        tag: entry.tag,
        timestamp: entry.timestamp,
        error: entry.error,
        stackTrace: entry.stackTrace,
        data: LogRedactor.redact(entry.data),
        loggerName: entry.loggerName,
        category: entry.category,
        // Override origin if it's default (app) and we have a specific default (worker)
        origin: (entry.origin == LogOrigin.app && _defaultOrigin != null)
            ? _defaultOrigin
            : entry.origin,
        // Override workerName if null and we have a default
        workerName: entry.workerName ?? _defaultWorkerName,
        correlationId: entry.correlationId,
      );

      // 2. Add to buffer
      _buffer.add(effectiveEntry);
    } catch (e, stack) {
      if (kDebugMode) {
        stderr.writeln('LOGGING SYSTEM FAILURE: $e');
        stderr.writeln(stack);
      }
    }
  }

  @override
  Future<List<LogEntry>> getLogs({
    DateTime? from,
    LogLevel? minLevel,
    String? tag,
  }) async {
    try {
      await _buffer.flush();

      if (_dao == null) return [];

      final allLogs = await _dao.getAllLogs();

      return allLogs.where((log) {
        if (from != null && log.timestamp.isBefore(from)) {
          return false;
        }
        if (minLevel != null && log.level.index < minLevel.index) {
          return false;
        }
        if (tag != null && log.tag != tag) {
          return false;
        }
        return true;
      }).toList();
    } catch (e) {
      if (kDebugMode) {
        debugPrint('Failed to get logs: $e');
      }
      return [];
    }
  }

  @override
  Future<void> clearLogs({Duration? olderThan}) async {
    try {
      if (_dao == null) return;

      if (olderThan != null) {
        final cutoff = DateTime.now().subtract(olderThan);
        await _dao.deleteOlderThan(cutoff);
      } else {
        await _dao.deleteAllLogs();
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('Failed to clear logs: $e');
      }
      rethrow;
    }
  }

  @override
  Future<File> exportLogs({bool compressed = true}) async {
    try {
      await _buffer.flush();

      if (_dao == null) {
        throw Exception('Database not available for export');
      }

      final logs = await _dao.getAllLogs();

      if (logs.isEmpty) {
        throw Exception('No logs to export');
      }

      if (compressed) {
        return await LogCompressor.compressAsZip(logs);
      } else {
        return await LogCompressor.compress(logs);
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('Failed to export logs: $e');
      }
      rethrow;
    }
  }

  @override
  Future<void> flush() async {
    await _buffer.flush();
  }

  /// Called by LogBuffer when it flushes
  Future<void> onFlush(List<LogEntry> entries) async {
    if (entries.isEmpty) return;

    // Group entries by sink ID
    final batches = <String, List<LogEntry>>{
      'console': [],
      'drift_main': [],
      'file_default': [],
      'remote_primary': [],
    };

    for (final entry in entries) {
      final sinks = _routingRepository.resolveSinksFor(entry);
      for (final sink in sinks) {
        if (batches.containsKey(sink.id)) {
          batches[sink.id]!.add(entry);
        }
      }
    }

    // Process batches
    await Future.wait([
      _processBatch('console', batches['console']!),
      _processBatch('drift_main', batches['drift_main']!),
      _processBatch('file_default', batches['file_default']!),
      _processBatch('remote_primary', batches['remote_primary']!),
    ]);
  }

  Future<void> _processBatch(String sinkId, List<LogEntry> batch) async {
    if (batch.isEmpty) return;

    try {
      switch (sinkId) {
        case 'console':
          for (final entry in batch) {
            await _consoleDataSource.log(entry);
          }
          break;
        case 'drift_main':
          if (_dao != null) {
            await _dao.insertBatch(batch);
          } else if (_workerDelegate != null) {
            // Fallback/Delegate: Log via Worker Service (Isolate Communication)
            // This allows the main app to handle persistence
            for (final log in batch) {
              // Construct a message that preserves data and hints at level
              var finalMessage = log.message;

              // Append data JSON if present
              if (log.data != null) {
                try {
                  finalMessage += ' ${jsonEncode(log.data)}';
                } catch (_) {}
              }

              // Prefix with Error/Warning if needed (for simple parsing)
              if (log.level == LogLevel.error || log.level == LogLevel.fatal) {
                // If it already says Error, don't duplicate
                if (!finalMessage.toLowerCase().contains('error')) {
                  finalMessage = "ERROR: $finalMessage";
                }
              } else if (log.level == LogLevel.warning) {
                if (!finalMessage.toLowerCase().contains('warning')) {
                  finalMessage = "WARNING: $finalMessage";
                }
              }

              await _workerDelegate.logForWorker(
                  log.workerName ?? _defaultWorkerName ?? 'unknown',
                  finalMessage);
            }
          }
          break;
        case 'file_default':
          await _fileDataSource.appendBatch(batch);
          break;
        case 'remote_primary':
          await _remoteDataSource.sendBatch(batch);
          break;
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('Failed to process batch for sink $sinkId: $e');
      }
    }
  }
}

