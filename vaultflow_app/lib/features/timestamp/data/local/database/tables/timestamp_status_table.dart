// lib/core/db/modules/timestamp/timestamp_status_table.dart

import 'package:drift/drift.dart';

@DataClassName('TimestampStatusData')
class TimestampStatus extends Table {
  @override
  String get tableName => 'timestamp_status';

  IntColumn get id => integer()();

  TextColumn get descrizione => text().unique()();

  @override
  Set<Column> get primaryKey => {id};
}
