// lib/core/db/modules/timestamp/Timestamp_JustificationModel_table.dart

import 'package:drift/drift.dart';

import 'timestamp_sync_table.dart';

@DataClassName('TimestampJustificationData')
class TimestampJustification extends Table {
  @override
  String get tableName => 'timestamp_justification_sync';

  IntColumn get id => integer().autoIncrement()();

  /// ID del Timestamp associato (locale)
  IntColumn get fkTimestamp => integer()
      .references(TimestampSync, #id, onDelete: KeyAction.cascade)
      .named('fk_timestamp')();

  /// ID del Timestamp associato sul server (nullable per offline)
  IntColumn get serverTimestampId =>
      integer().nullable().named('server_timestamp_id')();

  TextColumn get descrizione => text()();

  /// Tipo: 'ritardo' o 'uscita_anticipata'
  TextColumn get tipo => text()();

  DateTimeColumn get createdAt =>
      dateTime().withDefault(currentDateAndTime).named('created_at')();

  /// Stato sincronizzazione: 'pending' | 'synced' | 'failed'
  TextColumn get syncStatus =>
      text().withDefault(const Constant('pending')).named('sync_status')();

  DateTimeColumn get syncedAt => dateTime().nullable().named('synced_at')();
}
