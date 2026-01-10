// lib/features/debug/domain/repositories/worker_debug_repository.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/entities/worker_debug_info.dart';

abstract class WorkerDebugRepository {
  /// Get all workers with their debug information
  Future<Either<Failure, List<WorkerDebugInfo>>> getWorkersDebugInfo();

  /// Force run a specific worker
  Future<Either<Failure, void>> forceRunWorker(String workerKey);

  /// Refresh worker debug information
  Future<Either<Failure, void>> refresh();

  /// Cancel a specific worker
  Future<Either<Failure, void>> cancelWorker(String workerKey);

  /// Cancel all workers
  Future<Either<Failure, void>> cancelAllWorkers();
}

