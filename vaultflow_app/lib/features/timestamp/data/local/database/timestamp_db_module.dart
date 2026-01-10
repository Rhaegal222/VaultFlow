import 'package:drift/drift.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/db/core/repository_registration.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'daos/timestamp_dao.dart';
import 'daos/timestamp_dao_impl.dart';

// Export per schema bundle
export 'tables/timestamp_sync_table.dart';
export 'tables/timestamp_error_log_table.dart';
export 'tables/timestamp_position_table.dart';
export 'tables/timestamp_justification_table.dart';
export 'tables/timestamp_type_table.dart';
export 'tables/timestamp_status_table.dart';

export 'daos/timestamp_dao.dart';
export 'daos/timestamp_dao_impl.dart';

/// Migrations per il modulo Timestamp
final timestampMigrations = <MigrationMetadata>[
  const MigrationMetadata(
    version: 3,
    description: 'Create Timestamp entity-based sync tables',
    tableName: 'timestamp_sync',
    execute: _createTimestampTables,
  ),
  const MigrationMetadata(
    version: 5,
    description:
        'Ensure Timestamp entity-based sync tables exist (Fix missing tables)',
    tableName: 'timestamp_sync',
    execute: _createTimestampTables,
  ),
];

Future<void> _createTimestampTables(Migrator m) async {
  final db = m.database as AppDatabase;

  Future<void> createIfNotExists(TableInfo table) async {
    final result = await m.database
        .customSelect(
          "SELECT name FROM sqlite_master WHERE type='table' AND name='${table.actualTableName}'",
        )
        .get();

    if (result.isEmpty) {
      await m.createTable(table);
    }
  }

  // (Queste tabelle contengono dati scaricati dal server)
  await createIfNotExists(db.timestampType);
  await createIfNotExists(db.timestampStatus);

  // (Queste tabelle gestiscono la logica offline)
  await createIfNotExists(db.timestampSync);
  await createIfNotExists(db.timestampJustification);
  await createIfNotExists(db.timestampPosition);
  await createIfNotExists(db.timestampErrorLog);

  // Tabella Timestamp
  await m.database.customStatement('''
    CREATE INDEX IF NOT EXISTS idx_Timestamp_sync_status 
    ON Timestamp_sync(sync_status)
  ''');

  await m.database.customStatement('''
    CREATE INDEX IF NOT EXISTS idx_Timestamp_server_id 
    ON Timestamp_sync(server_id)
  ''');

  await m.database.customStatement('''
    CREATE INDEX IF NOT EXISTS idx_Timestamp_end 
    ON Timestamp_sync(end)
  ''');

  // Tabella Posizioni
  await m.database.customStatement('''
    CREATE INDEX IF NOT EXISTS idx_posizione_timestamp_id 
    ON Timestamp_posizione_sync(timestamp_id)
  ''');

  await m.database.customStatement('''
    CREATE INDEX IF NOT EXISTS idx_posizione_sync_status 
    ON Timestamp_posizione_sync(sync_status)
  ''');

  // Tabella Giustificazioni
  await m.database.customStatement('''
    CREATE INDEX IF NOT EXISTS idx_JustificationModel_timestamp_id 
    ON timestamp_justification_sync(timestamp_id)
  ''');

  // Tabella Error Log
  await m.database.customStatement('''
    CREATE INDEX IF NOT EXISTS idx_error_log_timestamp_id 
    ON Timestamp_error_log(timestamp_id)
  ''');
}

/// Repository Registration
class TimestampDaoRegistration extends RepositoryRegistration<TimestampDao> {
  TimestampDaoRegistration();

  @override
  TimestampDao create(AppDatabase db) {
    return TimestampDaoImpl(db);
  }
}

final timestampDaoRegistration = TimestampDaoRegistration();

