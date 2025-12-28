import 'package:drift/drift.dart';

@DataClassName('LogEntryData')
class LogsTable extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get message => text()();
  TextColumn get level => text()(); // Stored as string (debug, info, etc.)
  DateTimeColumn get timestamp => dateTime()();
  TextColumn get error => text().nullable()();
  TextColumn get stackTrace => text().nullable()();

  // V3 Fields
  TextColumn get loggerName => text().nullable()();
  TextColumn get category => text().nullable()();
  TextColumn get origin =>
      text().nullable()(); // Stored as string (app, worker)
  TextColumn get workerName => text().nullable()();
  TextColumn get correlationId => text().nullable()();
  TextColumn get data => text().nullable()(); // Stored as JSON string
}
