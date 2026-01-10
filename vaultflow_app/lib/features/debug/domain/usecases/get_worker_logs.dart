import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';

/// Use case to get logs filtered by worker tag
class GetWorkerLogs {
  final LogRepository _repository;

  GetWorkerLogs(this._repository);

  Future<Either<Failure, List<LogEntry>>> call(String workerKey) async {
    try {
      final logs = await _repository.getLogs(tag: workerKey);
      return Right(logs);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }
}

