// lib/core/db/core/migration_metadata.dart
import 'package:drift/drift.dart';

class MigrationMetadata {
  final int version;

  final String description;

  final String tableName;

  final Future<void> Function(Migrator) execute;

  final String? moduleName;
  final DateTime? createdAt;

  const MigrationMetadata({
    required this.version,
    required this.description,
    required this.tableName,
    required this.execute,
    this.moduleName,
    this.createdAt,
  });

  /// Crea una copia della migration con alcuni campi modificati.
  MigrationMetadata copyWith({
    int? version,
    String? description,
    String? tableName,
    Future<void> Function(Migrator)? execute,
    String? moduleName,
    DateTime? createdAt,
  }) {
    return MigrationMetadata(
      version: version ?? this.version,
      description: description ?? this.description,
      tableName: tableName ?? this.tableName,
      execute: execute ?? this.execute,
      moduleName: moduleName ?? this.moduleName,
      createdAt: createdAt ?? this.createdAt,
    );
  }

  /// Rappresentazione stringa per debugging.
  @override
  String toString() {
    final parts = [
      'MigrationMetadata(v$version',
      if (moduleName != null) 'module: $moduleName',
      'table: $tableName',
      'desc: "$description"',
    ];
    return '${parts.join(', ')})';
  }

  /// Due migration sono uguali se hanno la stessa versione.
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      other is MigrationMetadata &&
          runtimeType == other.runtimeType &&
          version == other.version;

  @override
  int get hashCode => version.hashCode;

  /// Confronta due migration per ordinamento per versione.
  int compareTo(MigrationMetadata other) => version.compareTo(other.version);
}
