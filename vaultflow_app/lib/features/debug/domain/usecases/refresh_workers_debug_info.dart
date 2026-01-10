// lib/features/debug/domain/usecases/refresh_workers_debug_info.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/worker_debug_repository.dart';

class RefreshWorkersDebugInfo {
  final WorkerDebugRepository repository;

  RefreshWorkersDebugInfo(this.repository);

  Future<Either<Failure, void>> call() {
    return repository.refresh();
  }
}

