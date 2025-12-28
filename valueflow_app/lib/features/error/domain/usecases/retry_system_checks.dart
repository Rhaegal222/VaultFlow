import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/features/error/domain/repositories/error_repository.dart';

class RetrySystemChecks {
  final ErrorRepository repository;

  RetrySystemChecks(this.repository);

  Future<Either<Failure, void>> call() async {
    return await repository.retrySystemChecks();
  }
}
