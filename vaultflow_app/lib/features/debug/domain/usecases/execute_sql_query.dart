// lib/features/debug/domain/usecases/execute_sql_query.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/database_debug_repository.dart';

class ExecuteSqlQuery {
  final DatabaseDebugRepository repository;

  ExecuteSqlQuery(this.repository);

  Future<Either<Failure, List<Map<String, dynamic>>>> call(String sql) {
    return repository.executeQuery(sql);
  }
}

