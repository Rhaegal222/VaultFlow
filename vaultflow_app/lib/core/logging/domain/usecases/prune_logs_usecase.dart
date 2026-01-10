import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';
import 'package:vaultflow_app/core/logging/logging_config.dart';

/// Use case for pruning old logs
class PruneLogsUseCase {
  final LogRepository _repository;

  PruneLogsUseCase(this._repository);

  /// Delete logs older than the configured retention period
  Future<void> call({Duration? olderThan}) async {
    final duration = olderThan ?? LoggingConfig.retentionPeriod;
    return _repository.clearLogs(olderThan: duration);
  }
}

