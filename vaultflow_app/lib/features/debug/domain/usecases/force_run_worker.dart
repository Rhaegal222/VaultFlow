// lib/features/debug/domain/usecases/force_run_worker.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/worker_debug_repository.dart';

class ForceRunWorker {
  final WorkerDebugRepository repository;

  ForceRunWorker(this.repository);

  Future<Either<Failure, void>> call(String workerKey) {
    return repository.forceRunWorker(workerKey);
  }
}

