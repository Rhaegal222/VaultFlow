import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_sink_descriptor.dart';
import 'package:vaultflow_app/core/logging/logging_config.dart';

/// Repository responsible for determining which sinks should receive a log entry
abstract class LogRoutingRepository {
  /// Resolves the list of active sinks for a specific log entry
  /// based on configuration, routing rules, and worker profiles.
  List<LogSinkDescriptor> resolveSinksFor(LogEntry entry);

  /// Gets the logging profile for a specific worker, if defined.
  WorkerLoggingProfile? getWorkerProfile(String workerName);
}

