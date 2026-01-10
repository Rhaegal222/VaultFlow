// lib/features/debug/data/repositories/worker_debug_repository_impl.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/data/datasources/worker_debug_local_data_source.dart';
import 'package:vaultflow_app/features/debug/domain/entities/worker_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/worker_debug_repository.dart';

class WorkerDebugRepositoryImpl implements WorkerDebugRepository {
  final WorkerDebugLocalDataSource localDataSource;

  WorkerDebugRepositoryImpl({
    required this.localDataSource,
  });

  @override
  Future<Either<Failure, List<WorkerDebugInfo>>> getWorkersDebugInfo() async {
    try {
      // Refresh data from disk to see background updates
      await localDataSource.refresh();

      final allWorkers = localDataSource.getAllWorkers();
      final scheduledStatus = await localDataSource.getScheduledWorkersStatus();

      final workersDebugInfo = <WorkerDebugInfo>[];

      for (final taskDef in allWorkers) {
        final key = taskDef.id;
        final isScheduled = scheduledStatus[key] ?? false;
        final executionCount = await localDataSource.getExecutionCount(key);
        final lastExecution = await localDataSource.getLastExecution(key);
        final lastStatus = await localDataSource.getLastStatus(key);

        workersDebugInfo.add(
          WorkerDebugInfo(
            name: taskDef.name,
            workerKey: taskDef.id,
            description: taskDef.description,
            interval: taskDef.interval,
            category: taskDef.category,
            isScheduled: isScheduled,
            executionCount: executionCount,
            lastExecution: lastExecution,
            lastStatus: lastStatus,
          ),
        );
      }

      return Right(workersDebugInfo);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> forceRunWorker(String workerKey) async {
    try {
      await localDataSource.forceRunWorker(workerKey);
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> refresh() async {
    // Refresh is handled by re-calling getWorkersDebugInfo
    return const Right(null);
  }

  @override
  Future<Either<Failure, void>> cancelWorker(String workerKey) async {
    try {
      await localDataSource.cancelWorker(workerKey);
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> cancelAllWorkers() async {
    try {
      await localDataSource.cancelAllWorkers();
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }
}

