// FILE: lib/core/usecases/usecase.dart
import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';

abstract class UseCase<Result, Params> {
  Future<Either<Failure, Result>> call(Params params);
}

class NoParams {}

