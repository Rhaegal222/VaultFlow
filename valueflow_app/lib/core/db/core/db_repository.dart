// lib/core/db/core/db_repository.dart
import 'package:drift/drift.dart';

/// Repository base generico per Drift con CRUD operations.
///
/// Type parameters:
/// - [DB]: Il database concreto (es. AppDatabase)
/// - [TBL]: Il tipo della tabella (es. $KeyValueTableTable)
/// - [D]: Il tipo della data class (es. KeyValueData)
abstract class DbRepository<DB extends GeneratedDatabase, TBL extends Table,
    D> {
  final DB db;

  DbRepository(this.db);

  /// Implementato dalle sottoclassi per specificare la tabella concreta.
  TableInfo<TBL, D> get table;

  Future<int> create(Insertable<D> entry) => db.into(table).insert(entry);

  Future<D?> findById(int id) =>
      (db.select(table)..where((t) => (t as dynamic).id.equals(id)))
          .getSingleOrNull();

  Future<List<D>> findAll() => db.select(table).get();

  Future<bool> update(Insertable<D> entry) => db.update(table).replace(entry);

  Future<int> deleteById(int id) =>
      (db.delete(table)..where((t) => (t as dynamic).id.equals(id))).go();

  Future<int> deleteAll() => db.delete(table).go();

  Future<int> count() async {
    final query = db.selectOnly(table)
      ..addColumns([table.$columns.first.count()]);
    final result = await query.getSingle();
    return result.read(table.$columns.first.count()) ?? 0;
  }

  Stream<List<D>> watchAll() => db.select(table).watch();

  Future<T> transaction<T>(Future<T> Function() action) =>
      db.transaction(() => action());
}
