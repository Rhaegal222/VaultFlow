import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/logging/domain/repositories/log_repository.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';

/// Use case for clearing all logs from the database
class ClearAllLogs implements UseCase<void, NoParams> {
  final LogRepository _repository;

  ClearAllLogs(this._repository);

  @override
  Future<Either<Failure, void>> call(NoParams params) async {
    try {
      await _repository.clearLogs();
      return const Right(null);
    } catch (e) {
      return Left(CacheFailure('Failed to clear logs: $e'));
    }
  }
}
