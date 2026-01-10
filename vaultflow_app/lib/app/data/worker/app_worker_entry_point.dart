import 'dart:ui';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/data/adapters/app_task_logger.dart';
import 'package:vaultflow_app/app/data/worker/app_task_bootstrap.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/flush_logs_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/worker/log_worker_bootstrap.dart';
import 'package:workmanager/workmanager.dart';

/// Entry point for background workers.
/// This function is called by WorkManager in a separate isolate.
@pragma('vm:entry-point')
void appWorkerEntryPoint() {
  Workmanager().executeTask((task, inputData) async {
    // Ensure plugins are initialized in the background isolate
    DartPluginRegistrant.ensureInitialized();

    // 1. Bootstrap Logging (Worker specific)
    await bootstrapWorkerLogging();

    final getIt = GetIt.I;
    final logUseCase = getIt<LogMessageUseCase>();
    final workerLogService = getIt<WorkerLogService>();
    final flushUseCase = getIt<FlushLogsUseCase>();

    // 2. Create Logger Adapter
    // We use the logical task name (without suffixes) to ensure logs are grouped correctly
    // Normalize worker name by removing task-specific suffixes:
    // - _immediate (e.g., timestamp_sync_immediate → timestamp_sync)
    // This ensures all related task executions log to the same file
    final immediatePattern = RegExp(r'_immediate$');

    final normalizedWorkerName = task.replaceAll(immediatePattern, '');
    final loggerAdapter = AppTaskLogger(
      logUseCase,
      workerLogService,
      workerName: normalizedWorkerName,
    );

    try {
      // 3. Delegate to Domain Bootstrap
      // We pass the logger adapter so the domain doesn't depend on logging module
      return await AppTaskBootstrap.execute(
        task: task,
        inputData: inputData,
        logger: loggerAdapter,
      );
    } catch (e, st) {
      loggerAdapter.fatal('Worker execution failed: $e',
          error: e, stackTrace: st);
      return Future.value(false);
    } finally {
      // 4. Force Flush Logs
      await flushUseCase();
    }
  });
}

