// lib/core/db/schema_migrations.dart
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';

/// Aggregates all migrations from the provided list of feature modules.
List<MigrationMetadata> collectMigrations(List<FeatureModule> modules) {
  final allMigrations = <MigrationMetadata>[];
  for (final module in modules) {
    allMigrations.addAll(module.migrations);
  }
  // Sort by version to ensure correct execution order
  allMigrations.sort((a, b) => a.version.compareTo(b.version));
  return allMigrations;
}

