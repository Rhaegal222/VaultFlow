// lib/core/db/registry/table_registry.dart

import 'package:drift/drift.dart';
import 'package:flutter/widgets.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/db/schema_migrations.dart';
import 'package:vaultflow_app/app/di/app_modules.dart';

/// Un registro singleton che scopre e orchestra automaticamente tutte le migrazioni del database.
class TableRegistry {
  static final TableRegistry _instance = TableRegistry._().._autoDiscover();
  factory TableRegistry() => _instance;
  TableRegistry._();

  final Map<int, List<MigrationMetadata>> _migrations = {};
  final List<MigrationMetadata> _allDiscoveredMigrations = [];

  // lib/core/db/registry/table_registry.dart
  void _autoDiscover() {
    debugPrint('📦 TableRegistry: discovering migrations...');

    // Collect migrations from all active modules
    final allMigrations = collectMigrations(AppModules.activeModules);
    for (final migration in allMigrations) {
      _migrations.putIfAbsent(migration.version, () => []).add(migration);
      _allDiscoveredMigrations.add(migration);
    }

    debugPrint(
        '📦 Total: ${_allDiscoveredMigrations.length} migrations discovered');

    if (_allDiscoveredMigrations.isNotEmpty) {
      debugPrint('📊 Migration summary:');

      // Ordina per versione
      final sorted = List<MigrationMetadata>.from(_allDiscoveredMigrations)
        ..sort((a, b) => a.version.compareTo(b.version));

      for (final migration in sorted) {
        final module =
            migration.moduleName != null ? '📦 [${migration.moduleName}] ' : '';
        debugPrint(
            '\t⬆️ v${migration.version}: $module${migration.description}');
      }
    }
  }

  /// Restituisce le funzioni di migrazione da eseguire per passare dalla versione [from] alla [to].
  List<Future<void> Function(Migrator)> getMigrationsFor(int from, int to) {
    final migrations = <Future<void> Function(Migrator)>[];
    for (var v = from + 1; v <= to; v++) {
      final versionMigrations = _migrations[v] ?? [];
      for (final migration in versionMigrations) {
        migrations.add(migration.execute);
      }
    }
    return migrations;
  }

  /// Calcola la versione massima dello schema basandosi su tutte le migrazioni scoperte.
  int get maxVersion {
    if (_migrations.isEmpty) return 1;
    return _migrations.keys.reduce((a, b) => a > b ? a : b);
  }

  /// Restituisce una lista non modificabile di tutte le migrazioni scoperte, per diagnostica.
  // ignore: unused_element
  List<MigrationMetadata> get _allMigrations =>
      List.unmodifiable(_allDiscoveredMigrations);
}

