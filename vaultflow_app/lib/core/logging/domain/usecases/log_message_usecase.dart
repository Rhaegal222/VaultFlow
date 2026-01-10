import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';

/// Use case for logging messages
/// This is the primary entry point for all logging in the application
class LogMessageUseCase {
  final LogRepository _repository;

  LogMessageUseCase(this._repository);

  /// Log a message
  Future<void> call(LogEntry entry) async {
    return _repository.log(entry);
  }
}

