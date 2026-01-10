// lib/features/debug/domain/usecases/get_table_data.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/entities/database_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/database_debug_repository.dart';

class GetTableData {
  final DatabaseDebugRepository repository;

  GetTableData(this.repository);

  Future<Either<Failure, DatabaseDebugInfo>> call({
    required String tableName,
    List<String>? visibleColumns,
    int pageIndex = 0,
    String searchQuery = '',
    String? statusFilter,
  }) {
    return repository.getTableData(
      tableName: tableName,
      visibleColumns: visibleColumns,
      pageIndex: pageIndex,
      searchQuery: searchQuery,
      statusFilter: statusFilter,
    );
  }
}

