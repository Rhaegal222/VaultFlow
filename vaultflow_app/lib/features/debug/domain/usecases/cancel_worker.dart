import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/worker_debug_repository.dart';

class CancelWorker implements UseCase<void, String> {
  final WorkerDebugRepository repository;

  CancelWorker(this.repository);

  @override
  Future<Either<Failure, void>> call(String workerKey) async {
    return await repository.cancelWorker(workerKey);
  }
}

