// lib/features/debug/domain/usecases/get_workers_debug_info.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/entities/worker_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/worker_debug_repository.dart';

class GetWorkersDebugInfo {
  final WorkerDebugRepository repository;

  GetWorkersDebugInfo(this.repository);

  Future<Either<Failure, List<WorkerDebugInfo>>> call() {
    return repository.getWorkersDebugInfo();
  }
}

