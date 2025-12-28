import 'package:flutter/foundation.dart';
import 'package:vaultflow/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow/core/logging/domain/entities/log_sink_descriptor.dart';
import 'package:vaultflow/core/logging/domain/enums/log_origin.dart';

enum Environment { dev, staging, prod }

class SinkConfig {
  final LogSinkType type;
  final String
      id; // e.g. 'console', 'drift_main', 'file_default', 'remote_primary'
  final LogLevel minLevel;
  final bool enabled;
  final Map<String, dynamic>
      options; // path file, endpoint, headers, retention policy, etc.

  const SinkConfig({
    required this.type,
    required this.id,
    required this.minLevel,
    required this.enabled,
    this.options = const {},
  });
}

class RoutingRule {
  final String? loggerName; // e.g. 'Auth', 'WorkSession'
  final String? category; // e.g. 'network', 'worker', 'ui'
  final LogOrigin? origin; // app or worker
  final LogLevel? minLevelOverride;
  final List<String> sinkIds; // list of SinkConfig.id to use

  const RoutingRule({
    this.loggerName,
    this.category,
    this.origin,
    this.minLevelOverride,
    required this.sinkIds,
  });
}

class WorkerLoggingProfile {
  final String workerName; // e.g. 'location_tracking', 'timestamp_sync'
  final List<String> sinkIds; // preferred sinks for this worker
  final LogLevel? minLevelOverride;

  const WorkerLoggingProfile({
    required this.workerName,
    required this.sinkIds,
    this.minLevelOverride,
  });
}

/// Configuration for the logging system
class LoggingConfig {
  // V2 fields (backward compatible)
  static const bool enableConsole = kDebugMode;
  static const bool enableDrift = true;
  static const LogLevel minLevel =
      kReleaseMode ? LogLevel.warning : LogLevel.debug;
  static const int bufferSize = 20; // Writes to DB every 20 logs
  static const Duration flushInterval = Duration(seconds: 5);
  static const List<String> sensitiveKeys = [
    'password',
    'token',
    'auth',
    'authorization',
    'credit_card',
    'email',
    'phone',
    'ssn',
    'api_key',
  ];

  static const int maxLocalLogs = 10000;
  static const Duration retentionPeriod = Duration(days: 30);
  static const bool enableRemoteShipping = false;

  // V3 New Section: Environment and Sinks
  static const Environment environment =
      kReleaseMode ? Environment.prod : Environment.dev;

  static final List<SinkConfig> sinks = [
    const SinkConfig(
      type: LogSinkType.console,
      id: 'console',
      minLevel: LogLevel.debug,
      enabled: kDebugMode,
    ),
    const SinkConfig(
      type: LogSinkType.driftDb,
      id: 'drift_main',
      minLevel: LogLevel.info,
      enabled: true,
      options: {
        'maxRows': 10000,
        'pruneOlderThanDays': 30,
      },
    ),
    const SinkConfig(
      type: LogSinkType.file,
      id: 'file_default',
      minLevel: LogLevel.info,
      enabled: !kIsWeb,
      options: {
        'directory': 'logs',
        'maxFileSizeBytes': 5 * 1024 * 1024,
        'maxFiles': 5,
      },
    ),
    const SinkConfig(
      type: LogSinkType.remoteHttp,
      id: 'remote_primary',
      minLevel: LogLevel.warning,
      enabled: kReleaseMode,
      options: {
        'endpoint': 'https://logs.example.com/batch',
        'batchSize': 50,
        'timeoutMs': 5000,
      },
    ),
  ];

  static final List<RoutingRule> routingRules = [
    // Example: all 'worker' category logs go to DB + file
    const RoutingRule(
      category: 'worker',
      origin: LogOrigin.worker,
      sinkIds: ['drift_main', 'file_default'],
    ),
    // Example: 'network' logs -> console in dev, remote in prod
    const RoutingRule(
      category: 'network',
      sinkIds: kReleaseMode ? ['remote_primary'] : ['console'],
    ),
  ];

  static final List<WorkerLoggingProfile> workerProfiles = [
    const WorkerLoggingProfile(
      workerName: 'location_tracking',
      sinkIds: ['drift_main', 'file_default'],
      minLevelOverride: LogLevel.info,
    ),
    const WorkerLoggingProfile(
      workerName: 'timestamp_sync',
      sinkIds: ['drift_main', 'remote_primary'],
      minLevelOverride: LogLevel.warning,
    ),
  ];
}
