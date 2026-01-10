import 'package:drift/drift.dart';

/// Table for storing offline requests to be synced when online.
class SyncQueue extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get url => text()();
  TextColumn get method => text()(); // POST, PUT, PATCH, DELETE
  TextColumn get body => text().nullable()(); // JSON body
  TextColumn get headers => text().nullable()(); // JSON headers
  TextColumn get status => text().withDefault(
      const Constant('pending'))(); // pending, in_progress, failed, success
  IntColumn get retryCount => integer().withDefault(const Constant(0))();
  DateTimeColumn get createdAt => dateTime().withDefault(currentDateAndTime)();
  TextColumn get feature => text()(); // e.g. module id from FeatureModule
  TextColumn get error => text().nullable()(); // Last error message
}
