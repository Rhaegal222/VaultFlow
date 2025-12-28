import 'package:drift/drift.dart';
import 'package:vaultflow/features/assets/data/local/tables/assets_table.dart';

class Transactions extends Table {
  TextColumn get id => text()();
  RealColumn get amount => real()();
  DateTimeColumn get date => dateTime()();
  TextColumn get description => text().nullable()();
  TextColumn get category => text().nullable()(); // 'food', 'rent', etc.
  TextColumn get assetId => text().references(Assets, #id)();
  DateTimeColumn get updatedAt => dateTime().nullable()();

  @override
  Set<Column> get primaryKey => {id};
}
