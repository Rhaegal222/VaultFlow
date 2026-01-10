import 'dart:convert';

import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/tasks/domain/services/communication_service.dart';
import 'package:vaultflow_app/core/tasks/data/services/communication_service_impl.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_console_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_file_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/log_remote_datasource.dart';
import 'package:vaultflow_app/core/logging/data/datasources/worker_log_isolate_datasource.dart';
import 'package:vaultflow_app/core/logging/data/repositories/log_repository_impl.dart';
import 'package:vaultflow_app/core/logging/data/repositories/log_routing_repository_impl.dart';
import 'package:vaultflow_app/core/logging/data/utils/log_buffer.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_routing_repository.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/flush_logs_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';

/// Bootstraps the logging system for a background worker isolate.
///
/// Key difference from main app: logs are forwarded to main isolate via
/// CommunicationService since workers can't directly access the database.
Future<void> bootstrapWorkerLogging() async {
  final sl = GetIt.instance;

  // 0. Communication Service
  sl.registerLazySingleton<CommunicationService>(
      () => CommunicationServiceImpl());

  // 1. Data Sources
  sl.registerLazySingleton(() => LogConsoleDataSource());
  sl.registerLazySingleton(() => LogFileDataSource());
  sl.registerLazySingleton(() => LogRemoteDataSource());
  // Register WorkerLogService for direct worker logging
  sl.registerLazySingleton<WorkerLogService>(
      () => WorkerLogIsolateDataSource(communicationService: sl()));

  // 2. Repositories
  sl.registerLazySingleton<LogRoutingRepository>(
    () => LogRoutingRepositoryImpl(),
  );

  // 3. LogBuffer & Repository with CommunicationService forwarding
  sl.registerLazySingleton<LogRepository>(() {
    late LogRepositoryImpl repository;
    final communicationService = sl<CommunicationService>();

    final buffer = LogBuffer(onFlush: (entries) async {
      // First, let the repository handle console/file/remote sinks
      await repository.onFlush(entries);

      // Then, forward ALL logs to main isolate via CommunicationService
      // so they get persisted in the main app database
      _forwardLogsToMainIsolate(entries, communicationService);
    });

    repository = LogRepositoryImpl(
      dao: null, // No DB access in worker isolate
      buffer: buffer,
      routingRepository: sl<LogRoutingRepository>(),
      consoleDataSource: sl<LogConsoleDataSource>(),
      fileDataSource: sl<LogFileDataSource>(),
      remoteDataSource: sl<LogRemoteDataSource>(),
    );

    return repository;
  });

  // 4. Use Cases
  sl.registerLazySingleton(() => LogMessageUseCase(sl<LogRepository>()));
  sl.registerLazySingleton(() => FlushLogsUseCase(sl<LogRepository>()));
}

/// Forwards log entries to the main isolate via CommunicationService.
/// The main isolate will persist them to the database.
void _forwardLogsToMainIsolate(
    List<LogEntry> entries, CommunicationService communicationService) {
  for (final entry in entries) {
    // Serialize data as JSON to preserve structure (for HTTP request/response)
    String? serializedData;
    if (entry.data != null) {
      try {
        serializedData = jsonEncode(entry.data);
      } catch (_) {
        serializedData = entry.data.toString();
      }
    }

    final payload = {
      'type': 'WORKER_LOG',
      'worker': entry.workerName ?? entry.loggerName ?? 'BackgroundWorker',
      'message': entry.message,
      'timestamp': entry.timestamp.toIso8601String(),
      'level': entry.level.name,
      'category': entry.category,
      'origin': entry.origin.name,
      'error': entry.error?.toString(),
      'stackTrace': entry.stackTrace?.toString(),
      'data': serializedData, // JSON string that preserves structure
    };

    // Fire and forget - send to main isolate
    communicationService.sendToMain(payload);
  }
}

