import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';

class LogRemoteDataSource {
  Future<void> sendBatch(List<LogEntry> entries) async {
    // Stub implementation
    // In a real implementation, this would send logs to a remote server
    // using Dio or http client.
    await Future.delayed(const Duration(milliseconds: 100));
  }
}

