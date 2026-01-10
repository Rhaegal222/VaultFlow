import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/features/debug/domain/repositories/database_debug_repository.dart';

class GetDatabaseHeaderCounts {
  final DatabaseDebugRepository repository;

  GetDatabaseHeaderCounts(this.repository);

  Future<Either<Failure, Map<String, int>>> call() async {
    return await repository.getHeaderCounts();
  }
}
