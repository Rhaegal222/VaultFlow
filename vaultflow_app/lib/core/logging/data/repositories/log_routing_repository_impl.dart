import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_sink_descriptor.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_routing_repository.dart';
import 'package:vaultflow_app/core/logging/logging_config.dart';

class LogRoutingRepositoryImpl implements LogRoutingRepository {
  @override
  List<LogSinkDescriptor> resolveSinksFor(LogEntry entry) {
    final activeSinks = <LogSinkDescriptor>[];

    // 1. Get all available sinks from config
    final allSinks = LoggingConfig.sinks.where((s) => s.enabled).toList();

    // 2. Determine applicable sink IDs based on routing rules
    final applicableSinkIds = _determineApplicableSinkIds(entry);

    // 3. Filter sinks
    for (final sinkConfig in allSinks) {
      // If specific sinks are mandated by rules, only include those.
      // If no specific rules apply, use all enabled sinks (default behavior).
      // However, usually we want a default set.
      // Let's assume: if rules match, use ONLY those sinks.
      // If NO rules match, use a default set (e.g., console + drift).
      // Or better: check if this sink is in the applicable list.

      if (applicableSinkIds.isNotEmpty &&
          !applicableSinkIds.contains(sinkConfig.id)) {
        continue;
      }

      // 4. Check Log Level
      // Priority: Rule Override > Worker Profile Override > Sink Min Level > Global Min Level
      final effectiveMinLevel = _calculateEffectiveMinLevel(entry, sinkConfig);

      if (entry.level.index >= effectiveMinLevel.index) {
        activeSinks.add(LogSinkDescriptor(
          id: sinkConfig.id,
          type: sinkConfig.type,
          minLevel: effectiveMinLevel,
          enabled: true,
          options: sinkConfig.options,
        ));
      }
    }

    return activeSinks;
  }

  @override
  WorkerLoggingProfile? getWorkerProfile(String workerName) {
    try {
      return LoggingConfig.workerProfiles.firstWhere(
        (p) => p.workerName == workerName,
      );
    } catch (_) {
      return null;
    }
  }

  Set<String> _determineApplicableSinkIds(LogEntry entry) {
    final sinkIds = <String>{};
    bool ruleMatched = false;

    // A. Check Worker Profile first (highest priority for workers)
    if (entry.origin == LogOrigin.worker && entry.workerName != null) {
      final profile = getWorkerProfile(entry.workerName!);
      if (profile != null) {
        sinkIds.addAll(profile.sinkIds);
        ruleMatched = true;
      }
    }

    // B. Check Routing Rules
    for (final rule in LoggingConfig.routingRules) {
      if (_isRuleApplicable(rule, entry)) {
        sinkIds.addAll(rule.sinkIds);
        ruleMatched = true;
      }
    }

    // If no specific rules matched, we might want a default strategy.
    // For V3, let's say if no rules match, we default to 'console' and 'drift_main' (if enabled).
    if (!ruleMatched) {
      // Default fallback
      sinkIds.add('console');
      sinkIds.add('drift_main');
    }

    return sinkIds;
  }

  bool _isRuleApplicable(RoutingRule rule, LogEntry entry) {
    if (rule.loggerName != null && rule.loggerName != entry.loggerName) {
      return false;
    }
    if (rule.category != null && rule.category != entry.category) {
      return false;
    }
    if (rule.origin != null && rule.origin != entry.origin) {
      return false;
    }
    return true;
  }

  LogLevel _calculateEffectiveMinLevel(LogEntry entry, SinkConfig sink) {
    // 1. Rule Override
    for (final rule in LoggingConfig.routingRules) {
      if (_isRuleApplicable(rule, entry) && rule.minLevelOverride != null) {
        return rule.minLevelOverride!;
      }
    }

    // 2. Worker Profile Override
    if (entry.origin == LogOrigin.worker && entry.workerName != null) {
      final profile = getWorkerProfile(entry.workerName!);
      if (profile?.minLevelOverride != null) {
        return profile!.minLevelOverride!;
      }
    }

    // 3. Sink Min Level
    // 4. Global Min Level (LoggingConfig.minLevel) is implicit in Sink Config usually,
    // but let's respect the sink's configured minLevel as the baseline.
    return sink.minLevel;
  }
}

