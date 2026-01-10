// lib/features/debug/domain/usecases/clear_database_table.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/database_debug_repository.dart';

class ClearDatabaseTable {
  final DatabaseDebugRepository repository;

  ClearDatabaseTable(this.repository);

  Future<Either<Failure, void>> call(String tableName) {
    return repository.clearTable(tableName);
  }
}

