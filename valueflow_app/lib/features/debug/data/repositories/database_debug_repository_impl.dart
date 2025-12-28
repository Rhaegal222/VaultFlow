// lib/features/debug/data/repositories/database_debug_repository_impl.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/features/debug/data/datasources/database_debug_local_data_source.dart';
import 'package:vaultflow/features/debug/domain/entities/database_debug_info.dart';
import 'package:vaultflow/features/debug/domain/repositories/database_debug_repository.dart';

class DatabaseDebugRepositoryImpl implements DatabaseDebugRepository {
  final DatabaseDebugLocalDataSource localDataSource;
  static const int perPage = 20;

  DatabaseDebugRepositoryImpl({
    required this.localDataSource,
  });

  @override
  Future<Either<Failure, List<DbTableInfo>>> getTables() async {
    try {
      final tables = await localDataSource.getTables();
      return Right(tables);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, DatabaseDebugInfo>> getTableData({
    required String tableName,
    List<String>? visibleColumns,
    int pageIndex = 0,
    String searchQuery = '',
    String? statusFilter,
  }) async {
    try {
      // Get all columns if not provided
      final allColumns = await localDataSource.getTableColumns(tableName);
      final columns = visibleColumns ?? allColumns.take(5).toList();

      // Build WHERE clause
      final whereClause = _buildWhereClause(
        columns: columns,
        searchQuery: searchQuery,
        statusFilter: statusFilter,
      );

      // Get counts
      final totalCount = await localDataSource.countTableRows(tableName, null);
      final visibleCount =
          await localDataSource.countTableRows(tableName, whereClause);

      // Get paginated rows
      final offset = pageIndex * perPage;
      final rows = await localDataSource.getTableRows(
        tableName: tableName,
        limit: perPage,
        offset: offset,
        whereClause: whereClause,
      );

      // Determine available statuses for filter chips
      final availableStatuses = _getAvailableStatuses(tableName);

      // Get tables info
      final tables = await localDataSource.getTables();

      return Right(DatabaseDebugInfo(
        tables: tables,
        selectedTable: tableName,
        rows: rows,
        allColumns: allColumns,
        visibleColumns: columns,
        totalCount: totalCount,
        visibleCount: visibleCount,
        pageIndex: pageIndex,
        searchQuery: searchQuery,
        statusFilter: statusFilter,
        availableStatuses: availableStatuses,
      ));
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, List<String>>> getTableColumns(
      String tableName) async {
    try {
      final columns = await localDataSource.getTableColumns(tableName);
      return Right(columns);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> clearTable(String tableName) async {
    try {
      await localDataSource.clearTable(tableName);
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, List<Map<String, dynamic>>>> executeQuery(
      String sql) async {
    try {
      final results = await localDataSource.executeQuery(sql);
      return Right(results);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, Map<String, int>>> getHeaderCounts() async {
    // TODO: Implement when Timestamp feature is available
    // Currently returns empty counts since TimestampDao doesn't exist
    return const Right({
      'marcatempoStartCount': 0,
      'marcatempoStopCount': 0,
      'posizioniCount': 0,
      'giustificazioniCount': 0,
      'errorLogCount': 0,
    });
  }

  @override
  Future<Either<Failure, void>> clearSyncedData() async {
    // TODO: Implement when Timestamp feature is available
    // Currently a no-op since TimestampDao doesn't exist
    return const Right(null);
  }

  @override
  Future<Either<Failure, void>> resetDatabase() async {
    try {
      await clearSyncedData();
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  String? _buildWhereClause({
    required List<String> columns,
    required String searchQuery,
    String? statusFilter,
  }) {
    final clauses = <String>[];

    if (searchQuery.isNotEmpty) {
      final safeQuery = searchQuery.replaceAll("'", "''");
      final searchClauses =
          columns.map((key) => "$key LIKE '%$safeQuery%'").join(' OR ');
      if (searchClauses.isNotEmpty) {
        clauses.add('($searchClauses)');
      }
    }

    if (statusFilter != null) {
      clauses.add("sync_status = '$statusFilter'");
    }

    return clauses.isEmpty ? null : 'WHERE ${clauses.join(' AND ')}';
  }

  List<String> _getAvailableStatuses(String tableName) {
    if (tableName == 'timestamp_sync') {
      return [
        'pending_start',
        'pending_stop',
        'synced',
        'failed',
        'synced_reference',
      ];
    }
    return [];
  }
}
