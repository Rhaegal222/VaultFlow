import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/features/error/domain/repositories/error_repository.dart';

class OpenLocationSettings {
  final ErrorRepository repository;

  OpenLocationSettings(this.repository);

  Future<Either<Failure, void>> call() async {
    return await repository.openLocationSettings();
  }
}
