// lib/core/db/modules/timestamp/timestamp_type_table.dart

import 'package:drift/drift.dart';

@DataClassName('TimestampTypeData')
class TimestampType extends Table {
  @override
  String get tableName => 'timestamp_type';

  IntColumn get id => integer()();

  TextColumn get descrizione => text().unique()();

  @override
  Set<Column> get primaryKey => {id};
}
