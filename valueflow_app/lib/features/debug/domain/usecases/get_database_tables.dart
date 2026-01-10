// lib/features/debug/domain/usecases/get_database_tables.dart

import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/features/debug/domain/entities/database_debug_info.dart';
import 'package:kmsmobile/features/debug/domain/repositories/database_debug_repository.dart';

class GetDatabaseTables {
  final DatabaseDebugRepository repository;

  GetDatabaseTables(this.repository);

  Future<Either<Failure, List<DbTableInfo>>> call() {
    return repository.getTables();
  }
}
