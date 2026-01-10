import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';

enum LogSinkType {
  console,
  driftDb,
  file,
  remoteHttp,
  osLog,
  custom,
}

class LogSinkDescriptor {
  final String id;
  final LogSinkType type;
  final LogLevel minLevel;
  final bool enabled;
  final Map<String, dynamic> options;

  const LogSinkDescriptor({
    required this.id,
    required this.type,
    required this.minLevel,
    required this.enabled,
    this.options = const {},
  });

  @override
  String toString() {
    return 'LogSinkDescriptor(id: $id, type: $type, minLevel: $minLevel, enabled: $enabled)';
  }
}

