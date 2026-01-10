import 'package:drift/drift.dart';

@DataClassName('TimestampData')
class TimestampSync extends Table {
  @override
  String get tableName => 'timestamp_sync';

  IntColumn get id => integer().autoIncrement()();

  IntColumn get serverId => integer().nullable().unique().named('server_id')();

  IntColumn get fkUtente => integer().named('fk_utente')();

  DateTimeColumn get start => dateTime()();

  DateTimeColumn get end => dateTime().nullable()();

  IntColumn get tipoId =>
      integer().withDefault(const Constant(1)).named('tipo_id')();

  IntColumn get statoId =>
      integer().withDefault(const Constant(1)).named('stato_id')();

  IntColumn get minutiConfermati =>
      integer().withDefault(const Constant(0)).named('minuti_confermati')();

  TextColumn get indirizzoStart => text().nullable().named('indirizzo_start')();

  TextColumn get indirizzoStop => text().nullable().named('indirizzo_stop')();

  BoolColumn get stopAutomatico =>
      boolean().withDefault(const Constant(false)).named('stop_automatico')();

  BoolColumn get justificationStart => boolean()
      .withDefault(const Constant(false))
      .named('justification_start')();

  BoolColumn get justificationEnd =>
      boolean().withDefault(const Constant(false)).named('justification_end')();

  // 'pending_start': Creato offline, da inviare a 'avviaTimestamp'
  // 'pending_stop': Fermato offline, da inviare a 'fermaTimestamp'
  // 'synced': Sincronizzato
  // 'failed': Errore (anche se i dettagli sono in TimestampErrorLog)
  TextColumn get syncStatus =>
      text().withDefault(const Constant('pending')).named('sync_status')();

  DateTimeColumn get createdAt =>
      dateTime().withDefault(currentDateAndTime).named('created_at')();

  DateTimeColumn get syncedAt => dateTime().nullable().named('synced_at')();
}
