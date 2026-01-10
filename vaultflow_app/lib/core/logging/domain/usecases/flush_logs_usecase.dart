import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';

class FlushLogsUseCase {
  final LogRepository _repository;

  FlushLogsUseCase(this._repository);

  Future<void> call() async {
    await _repository.flush();
  }
}

