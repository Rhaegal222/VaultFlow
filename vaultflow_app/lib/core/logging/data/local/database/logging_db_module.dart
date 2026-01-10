import 'package:drift/drift.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';

// Export per schema bundle
export 'package:vaultflow_app/core/db/core/migration_metadata.dart';

/// Migrations per il modulo Logging
final loggingMigrations = <MigrationMetadata>[
  const MigrationMetadata(
    version: 4,
    tableName: 'logs_table',
    moduleName: 'logging',
    description: 'Add Logging V3 fields to logs_table',
    execute: _addLoggingV3Fields,
  ),
];

Future<void> _addLoggingV3Fields(Migrator m) async {
  final db = m.database as AppDatabase;

  // Check if table exists
  final result = await m.database
      .customSelect(
        "SELECT name FROM sqlite_master WHERE type='table' AND name='logs_table'",
      )
      .get();

  if (result.isNotEmpty) {
    // Add new columns to existing logs_table
    await m.database.customStatement(
      'ALTER TABLE logs_table ADD COLUMN logger_name TEXT',
    );
    await m.database.customStatement(
      'ALTER TABLE logs_table ADD COLUMN category TEXT',
    );
    await m.database.customStatement(
      'ALTER TABLE logs_table ADD COLUMN origin TEXT',
    );
    await m.database.customStatement(
      'ALTER TABLE logs_table ADD COLUMN worker_name TEXT',
    );
    await m.database.customStatement(
      'ALTER TABLE logs_table ADD COLUMN correlation_id TEXT',
    );
    await m.database.customStatement(
      'ALTER TABLE logs_table ADD COLUMN data TEXT',
    );
  } else {
    // Create table if it doesn't exist
    await m.createTable(db.logsTable);
  }
}

