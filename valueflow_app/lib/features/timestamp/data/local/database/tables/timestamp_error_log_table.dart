// lib/core/db/modules/timestamp/Timestamp_error_log_table.dart

import 'package:drift/drift.dart';

import 'timestamp_sync_table.dart';

@DataClassName('TimestampErrorLogData')
class TimestampErrorLog extends Table {
  @override
  String get tableName => 'timestamp_error_log';

  IntColumn get id => integer().autoIncrement()();

  // Collega questo log al Timestamp LOCALE
  IntColumn get timestampId => integer()
      .references(TimestampSync, #id, onDelete: KeyAction.cascade)
      .named('timestamp_id')();

  // Tipo di operazione fallita
  TextColumn get operation => text()(); // Es: 'avvia', 'ferma', 'posizione'

  // Dettagli dell'errore
  TextColumn get errorMessage => text().nullable().named('error_message')();

  TextColumn get errorCode => text().nullable().named('error_code')();

  IntColumn get retryCount =>
      integer().withDefault(const Constant(0)).named('retry_count')();

  // Metadati al momento dell'errore
  TextColumn get deviceId => text().nullable().named('device_id')();

  TextColumn get appVersion => text().nullable().named('app_version')();

  TextColumn get buildNumber => text().nullable().named('build_number')();

  // Timestamp locale dell'errore
  DateTimeColumn get timestamp =>
      dateTime().withDefault(currentDateAndTime).named('timestamp')();

  // Stato sincronizzazione di questo log
  TextColumn get syncStatus =>
      text().named('sync_status').withDefault(const Constant('pending'))();

  // Data sincronizzazione di questo log
  DateTimeColumn get syncedAt => dateTime().nullable().named('synced_at')();
}
