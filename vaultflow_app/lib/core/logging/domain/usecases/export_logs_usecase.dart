import 'dart:io';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';

/// Use case for exporting logs
class ExportLogsUseCase {
  final LogRepository _repository;

  ExportLogsUseCase(this._repository);

  /// Export logs to a compressed file
  Future<File> call({bool compressed = true}) async {
    return _repository.exportLogs(compressed: compressed);
  }
}

