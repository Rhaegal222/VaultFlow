// lib/core/db/modules/timestamp/timestamp_position_table.dart

import 'package:drift/drift.dart';
import 'timestamp_sync_table.dart';

@DataClassName('TimestampPositionData')
class TimestampPosition extends Table {
  @override
  String get tableName => 'timestamp_position_sync';

  IntColumn get id => integer().autoIncrement()();

  IntColumn get serverId => integer().nullable().unique().named('server_id')();

  IntColumn get timestampId => integer()
      .references(TimestampSync, #id, onDelete: KeyAction.cascade)
      .named('timestamp_id')();

  // --- Coordinate (Obbligatorie) ---
  RealColumn get latitude => real()();
  RealColumn get longitude => real()();

  // --- Metadati Posizione (Opzionali) ---
  RealColumn get accuracy => real().nullable()();

  RealColumn get altitude => real().nullable()();
  RealColumn get altitudeAccuracy =>
      real().nullable().named('altitude_accuracy')();

  RealColumn get heading => real().nullable()();
  RealColumn get headingAccuracy =>
      real().nullable().named('heading_accuracy')();

  RealColumn get speed => real().nullable()();
  RealColumn get speedAccuracy => real().nullable().named('speed_accuracy')();

  // Orario rilevamento GPS
  DateTimeColumn get timestamp => dateTime()();

  // --- Controlli ---
  BoolColumn get isMocked =>
      boolean().withDefault(const Constant(false)).named('is_mocked')();

  // --- Stato Sync ---
  TextColumn get syncStatus =>
      text().withDefault(const Constant('pending')).named('sync_status')();

  DateTimeColumn get createdAt =>
      dateTime().withDefault(currentDateAndTime).named('created_at')();

  DateTimeColumn get syncedAt => dateTime().nullable().named('synced_at')();
}
