import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/error/domain/repositories/error_repository.dart';

class OpenDateTimeSettings {
  final ErrorRepository repository;

  OpenDateTimeSettings(this.repository);

  Future<Either<Failure, void>> call() async {
    return await repository.openDateTimeSettings();
  }
}

