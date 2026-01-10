import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/logging/logging_config.dart';

/// App-specific logging configuration.
/// This file defines which logs go where for specific features and workers.
/// It is injected into the Core Logging system at startup.
class AppLoggingProfiles {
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

