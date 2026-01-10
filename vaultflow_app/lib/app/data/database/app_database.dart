import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:drift/drift.dart';
import 'package:drift/native.dart';
import 'package:path_provider/path_provider.dart';
import 'package:path/path.dart' as p;

import 'package:vaultflow_app/core/db/core/db_config.dart';
import 'package:vaultflow_app/core/db/registry/table_registry.dart';
import 'package:vaultflow_app/core/db/offline/sync_queue_table.dart';
import 'package:vaultflow_app/core/logging/data/local/tables/logs_table.dart';
import 'package:vaultflow_app/core/logging/data/local/daos/log_dao.dart';

// Timestamp Feature Tables
import 'package:vaultflow_app/features/timestamp/timestamp_tables.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/daos/timestamp_dao_impl.dart';

part 'app_database.g.dart';

@DriftDatabase(
  tables: [
    // Core
    SyncQueue,
    // Log, // Removed legacy table

    // Timestamp Feature
    TimestampType,
    TimestampStatus,
    TimestampSync,
    TimestampJustification,
    TimestampPosition,
    TimestampErrorLog,
    LogsTable,
  ],
  daos: [
    LogDao,
    TimestampDaoImpl,
  ],
)
class AppDatabase extends _$AppDatabase {
  final DatabaseConfig config;

  AppDatabase._(super.e, this.config);

  AppDatabase.forTesting()
      : config = DatabaseConfig.development(),
        super(NativeDatabase.memory());

  static Future<AppDatabase> create(DatabaseConfig config) async {
    final executor = await _createExecutor(config);
    return AppDatabase._(executor, config);
  }

  static Future<QueryExecutor> _createExecutor(DatabaseConfig config) async {
    final dir = await getApplicationDocumentsDirectory();
    final file = File(p.join(dir.path, config.fileName));
    return NativeDatabase(file);
  }

  @override
  int get schemaVersion => TableRegistry().maxVersion;

  @override
  MigrationStrategy get migration => MigrationStrategy(
        onCreate: (m) => m.createAll(),
        onUpgrade: (m, from, to) async {
          try {
            final migrationsToRun = TableRegistry().getMigrationsFor(from, to);
            for (final migration in migrationsToRun) {
              await migration(m);
            }
          } catch (e) {
            // Migration failed - Destructive Fallback
            // Drop all tables and recreate
            for (final table in allTables) {
              await customStatement(
                  'DROP TABLE IF EXISTS ${table.actualTableName}');
            }
            await m.createAll();
          }
        },
        beforeOpen: (details) async {
          await customStatement('PRAGMA foreign_keys = ON');
          await customStatement('PRAGMA journal_mode = WAL');
          await customStatement('PRAGMA busy_timeout = 5000');
          // WAL mode works best with synchronous synchronization (default is usually normal or full)
          await customStatement('PRAGMA synchronous = NORMAL');
          // Self-healing: Ensure logs_table has V3 columns (workerName, origin)
          await _ensureLogsTableColumns();
        },
      );

  /// Deletes all rows from all registered tables within a transaction.
  Future<void> deleteAllData() async {
    try {
      await transaction(() async {
        for (final table in allTables) {
          await delete(table).go();
        }
      });
    } catch (e) {
      rethrow;
    }
    await customStatement('VACUUM;');
    // Re-seed static data to prevent application breakage after logout
    await seedStaticData();
  }

  /// Validates that the database contains EXACTLY the tables defined in `allTables`.
  /// Returns `true` if schema is valid, `false` if corrupted (extra or missing tables).
  Future<bool> validateDatabaseSchema() async {
    try {
      // 1. Get Expected Tables (drift metadata)
      final expectedTables =
          allTables.map((t) => t.actualTableName.toLowerCase()).toSet();

      // 2. Get Actual Tables (sqlite_master)
      final result = await customSelect(
        "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name NOT LIKE 'android_%'",
      ).get();

      final actualTables =
          result.map((row) => row.read<String>('name').toLowerCase()).toSet();

      // 3. Compare Sets
      final missing = expectedTables.difference(actualTables);
      final extra = actualTables.difference(expectedTables);

      if (missing.isNotEmpty || extra.isNotEmpty) {
        debugPrint(
            '🚨 [AppDatabase] Schema Mismatch! Missing: $missing, Extra: $extra');
        return false;
      }

      return true;
    } catch (e) {
      debugPrint('🚨 [AppDatabase] Schema Validation Failed: $e');
      // If we can't validate, assume it's fine or let migrations handle it.
      // But for strict check, usually returning false is safer if we want to force clean state.
      // However, if query fails, maybe DB is locked or broken. Let's return false to trigger nuke.
      return false;
    }
  }

  /// Attempts to repair the database schema by dropping extra tables
  /// AND creating missing tables.
  Future<void> repairDatabaseSchema() async {
    try {
      // 1. Get Expected and Actual Tables
      final expectedTablesMap = {
        for (var t in allTables) t.actualTableName.toLowerCase(): t
      };
      final expectedTableNames = expectedTablesMap.keys.toSet();

      final result = await customSelect(
        "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name NOT LIKE 'android_%'",
      ).get();
      final actualTables =
          result.map((row) => row.read<String>('name').toLowerCase()).toSet();

      // 2. Identify Extra and Missing Tables
      final extra = actualTables.difference(expectedTableNames);
      final missing = expectedTableNames.difference(actualTables);

      debugPrint('🛠️ [AppDatabase] Repairing Schema...');
      debugPrint('   - Extra: $extra');
      debugPrint('   - Missing: $missing');

      // 3. Drop Extra Tables
      if (extra.isNotEmpty) {
        for (final tableName in extra) {
          try {
            await customStatement('DROP TABLE IF EXISTS $tableName');
            debugPrint('  🗑️ Dropped extra table: $tableName');
          } catch (e) {
            debugPrint('  ❌ Failed to drop table $tableName: $e');
          }
        }
      }

      // 4. Create Missing Tables
      if (missing.isNotEmpty) {
        final migrator = Migrator(this);
        for (final tableName in missing) {
          try {
            final table = expectedTablesMap[tableName];
            if (table != null) {
              await migrator.createTable(table);
              debugPrint('  ✨ Created missing table: $tableName');
            }
          } catch (e) {
            debugPrint('  ❌ Failed to create table $tableName: $e');
          }
        }
      }

      // 5. Critical Column Check for logs_table (V3 fix)
      // This ensures that if the table existed but without V3 columns (workerName, origin),
      // they are added safely.
      if (actualTables.contains('logs_table')) {
        await _ensureLogsTableColumns();
      }

      if (extra.isEmpty && missing.isEmpty) {
        debugPrint('  ✅ Schema appears correct. No repair needed.');
      }
    } catch (e) {
      debugPrint('🚨 [AppDatabase] Repair Failed: $e');
    }
  }

  Future<void> _ensureLogsTableColumns() async {
    try {
      final result = await customSelect(
        "PRAGMA table_info(logs_table)",
      ).get();

      final columns =
          result.map((row) => row.read<String>('name').toLowerCase()).toSet();

      final requiredColumns = [
        'worker_name',
        'origin',
        'logger_name',
        'category',
        'correlation_id',
        'data'
      ];

      for (final col in requiredColumns) {
        if (!columns.contains(col)) {
          debugPrint('  🔧 Adding missing column $col to logs_table...');
          try {
            await customStatement(
                'ALTER TABLE logs_table ADD COLUMN $col TEXT');
          } catch (e) {
            debugPrint('  ⚠️ Failed to add column $col: $e');
          }
        }
      }
    } catch (e) {
      debugPrint('  ⚠️ Failed to verify logs_table columns: $e');
    }
  }

  /// Seeding static data for TimestampTypes.
  /// Should be called AFTER migration/schema validation.
  Future<void> seedStaticData() async {
    try {
      await batch((batch) {
        batch.insertAllOnConflictUpdate(timestampType, [
          const TimestampTypeCompanion(
              id: Value(1), descrizione: Value('LAVORATIVO')),
          const TimestampTypeCompanion(
              id: Value(2), descrizione: Value('STRAORDINARIO')),
          const TimestampTypeCompanion(
              id: Value(3), descrizione: Value("REPERIBILITA'")),
          const TimestampTypeCompanion(
              id: Value(4), descrizione: Value('TRASFERTA')),
        ]);
      });
      debugPrint('🌱 [AppDatabase] Static data seeded.');
    } catch (e) {
      debugPrint('🚨 [AppDatabase] Seeding failed: $e');
    }
  }

  /// Completely deletes the database file.
  Future<void> nukeDatabase() async {
    try {
      await close();
      final dir = await getApplicationDocumentsDirectory();
      final file = File(p.join(dir.path, config.fileName));
      if (await file.exists()) {
        await file.delete();
        debugPrint('☢️ [AppDatabase] Database file nuked: ${file.path}');
      }
    } catch (e) {
      debugPrint('🚨 [AppDatabase] Failed to nuke database: $e');
    }
  }
}

