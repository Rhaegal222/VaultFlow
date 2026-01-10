// lib/features/debug/domain/repositories/database_debug_repository.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/entities/database_debug_info.dart';

abstract class DatabaseDebugRepository {
  /// Get all database tables with row counts
  Future<Either<Failure, List<DbTableInfo>>> getTables();

  /// Get table data with filters and pagination
  Future<Either<Failure, DatabaseDebugInfo>> getTableData({
    required String tableName,
    List<String>? visibleColumns,
    int pageIndex = 0,
    String searchQuery = '',
    String? statusFilter,
  });

  /// Get table columns
  Future<Either<Failure, List<String>>> getTableColumns(String tableName);

  /// Clear a specific table
  Future<Either<Failure, void>> clearTable(String tableName);

  /// Execute custom SQL query
  Future<Either<Failure, List<Map<String, dynamic>>>> executeQuery(String sql);

  /// Get database header counts (TimestampModel specific)
  Future<Either<Failure, Map<String, int>>> getHeaderCounts();

  /// Clear synced data
  Future<Either<Failure, void>> clearSyncedData();

  /// Reset database (clear all data)
  Future<Either<Failure, void>> resetDatabase();
}

