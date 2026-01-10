class DatabaseConfig {
  final String fileName;
  final bool enableLogging;

  const DatabaseConfig({
    required this.fileName,
    this.enableLogging = false,
  });

  factory DatabaseConfig.production() => const DatabaseConfig(
        fileName: 'app_database.db',
        enableLogging: false,
      );

  factory DatabaseConfig.development() => const DatabaseConfig(
        fileName: 'app_database_dev.db',
        enableLogging: true,
      );
}
