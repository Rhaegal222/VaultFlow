import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/database_debug_repository.dart';

class ClearSyncedData {
  final DatabaseDebugRepository repository;

  ClearSyncedData(this.repository);

  Future<Either<Failure, void>> call() async {
    return await repository.clearSyncedData();
  }
}

