import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/worker_debug_repository.dart';

class CancelAllWorkers implements UseCase<void, NoParams> {
  final WorkerDebugRepository repository;

  CancelAllWorkers(this.repository);

  @override
  Future<Either<Failure, void>> call(NoParams params) async {
    return await repository.cancelAllWorkers();
  }
}

