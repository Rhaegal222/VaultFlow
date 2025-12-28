// lib/features/debug/data/datasources/database_debug_local_data_source.dart

import 'package:vaultflow/app/database/app_database.dart';
import 'package:vaultflow/features/debug/domain/entities/database_debug_info.dart';

abstract class DatabaseDebugLocalDataSource {
  Future<List<DbTableInfo>> getTables();
  Future<List<String>> getTableColumns(String tableName);
  Future<List<Map<String, dynamic>>> getTableRows({
    required String tableName,
    required int limit,
    required int offset,
    String? whereClause,
  });
  Future<int> countTableRows(String tableName, String? whereClause);
  Future<void> clearTable(String tableName);
  Future<List<Map<String, dynamic>>> executeQuery(String sql);
}

class DatabaseDebugLocalDataSourceImpl implements DatabaseDebugLocalDataSource {
  final AppDatabase? appDatabase;

  DatabaseDebugLocalDataSourceImpl({required this.appDatabase});

  @override
  Future<List<DbTableInfo>> getTables() async {
    if (appDatabase == null) return [];
    final result = await appDatabase!
        .customSelect("SELECT name FROM sqlite_master WHERE type='table';")
        .get();

    final names = result
        .map((row) => row.read<String>('name'))
        .where((n) => !n.startsWith('sqlite_') && !n.startsWith('drift_'))
        .toList()
      ..sort();

    final tables = <DbTableInfo>[];
    for (final name in names) {
      final count = await countTableRows(name, null);
      tables.add(DbTableInfo(name: name, rowCount: count));
    }

    return tables;
  }

  @override
  Future<List<String>> getTableColumns(String tableName) async {
    if (appDatabase == null) return [];
    final safeTable = tableName.replaceAll(RegExp(r'[^a-zA-Z0-9_]'), '');
    final result = await appDatabase!
        .customSelect("PRAGMA table_info('$safeTable');")
        .get();
    return result.map((row) => row.read<String>('name')).toList();
  }

  @override
  Future<List<Map<String, dynamic>>> getTableRows({
    required String tableName,
    required int limit,
    required int offset,
    String? whereClause,
  }) async {
    if (appDatabase == null) return [];
    final safeTable = tableName.replaceAll(RegExp(r'[^a-zA-Z0-9_]'), '');
    final where = whereClause ?? '';
    final query =
        'SELECT * FROM "$safeTable" $where LIMIT $limit OFFSET $offset';
    final result = await appDatabase!.customSelect(query).get();
    return result.map((row) => row.data).toList();
  }

  @override
  Future<int> countTableRows(String tableName, String? whereClause) async {
    if (appDatabase == null) return 0;
    final safeTable = tableName.replaceAll(RegExp(r'[^a-zA-Z0-9_]'), '');
    final where = whereClause ?? '';
    final query = 'SELECT COUNT(*) AS c FROM "$safeTable" $where';
    final result = await appDatabase!.customSelect(query).getSingle();
    return result.read<int>('c');
  }

  @override
  Future<void> clearTable(String tableName) async {
    if (appDatabase == null) return;
    final safeTable = tableName.replaceAll(RegExp(r'[^a-zA-Z0-9_]'), '');
    await appDatabase!.customStatement('DELETE FROM "$safeTable";');
  }

  @override
  Future<List<Map<String, dynamic>>> executeQuery(String sql) async {
    if (appDatabase == null) return [];
    final result = await appDatabase!.customSelect(sql).get();
    return result.map((row) => row.data).toList();
  }
}
