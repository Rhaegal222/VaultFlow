// lib/core/db/engine/introspection.dart
import 'package:drift/drift.dart';

class DbTableMeta {
  final String name;
  final int? rowCount;
  const DbTableMeta(this.name, this.rowCount);
}

class RowsPage {
  final List<Map<String, dynamic>> rows;
  final int total;
  const RowsPage({required this.rows, required this.total});
}

extension AppDatabaseIntrospection on GeneratedDatabase {
  Future<List<String>> listTables({bool includeSystem = false}) async {
    final rs = await customSelect(
      "SELECT name FROM sqlite_master WHERE type='table' ${includeSystem ? '' : "AND name NOT LIKE 'sqlite_%'"} ORDER BY name",
    ).get();
    return rs.map((r) => r.data['name'] as String).toList();
  }

  Future<List<DbTableMeta>> listTablesWithCounts(
      {bool includeSystem = false}) async {
    final names = await listTables(includeSystem: includeSystem);
    final metas = <DbTableMeta>[];
    for (final t in names) {
      final row =
          await customSelect("SELECT COUNT(*) AS c FROM $t").getSingleOrNull();
      final c = (row?.data['c'] as int?) ?? 0;
      metas.add(DbTableMeta(t, c));
    }
    return metas;
  }

  Future<List<String>> getAllColumns(String table) async {
    _ensureValidTableName(table);
    final rs = await customSelect("PRAGMA table_info($table)").get();
    return rs.map((r) => r.data['name'] as String).toList();
  }

  Future<List<String>> getPrimaryColumns(String table) async {
    _ensureValidTableName(table);
    final rs = await customSelect("PRAGMA table_info($table)").get();
    rs.sort((a, b) {
      final apk = (a.data['pk'] as int?) ?? 0;
      final bpk = (b.data['pk'] as int?) ?? 0;
      if (apk != bpk) return bpk.compareTo(apk);
      final acid = (a.data['cid'] as int?) ?? 0;
      final bcid = (b.data['cid'] as int?) ?? 0;
      return acid.compareTo(bcid);
    });
    final cols = rs.map((r) => r.data['name'] as String).toList();
    return cols.isEmpty ? ['id'] : cols.take(3).toList();
  }

  Future<RowsPage> fetchRows({
    required String table,
    required int pageIndex,
    required int pageSize,
    String? search,
    String? orderBy,
    bool descending = true,
  }) async {
    _ensureValidTableName(table);
    final cols = await getAllColumns(table);
    final safeOrder =
        (orderBy != null && cols.contains(orderBy)) ? orderBy : null;

    final totalRow =
        await customSelect("SELECT COUNT(*) AS c FROM $table").getSingle();
    final total = (totalRow.data['c'] as int?) ?? 0;

    final hasSearch = search != null && search.isNotEmpty;
    final whereClause =
        hasSearch ? "WHERE ${cols.map((c) => "$c LIKE ?").join(" OR ")}" : "";
    final args =
        hasSearch ? List.filled(cols.length, '%$search%') : const <Object?>[];

    final orderClause = safeOrder != null
        ? "ORDER BY $safeOrder ${descending ? 'DESC' : 'ASC'}"
        : "";
    final limit = pageSize;
    final offset = pageIndex * pageSize;

    final sql =
        "SELECT * FROM $table $whereClause $orderClause LIMIT $limit OFFSET $offset";
    final rows = await customSelect(
      sql,
      variables: args.map((v) => Variable.withString(v as String)).toList(),
    ).get();

    return RowsPage(rows: rows.map((r) => r.data).toList(), total: total);
  }

  Future<bool> clearTable(String table) async {
    _ensureValidTableName(table);
    await customStatement("DELETE FROM $table");
    return true;
  }

  // Valida il nome tabella contro sqlite_master
  Future<void> _ensureValidTableName(String table) async {
    final names = await listTables(includeSystem: true);
    if (!names.contains(table)) {
      throw ArgumentError.value(table, 'table', 'Nome tabella non valido');
    }
  }
}
