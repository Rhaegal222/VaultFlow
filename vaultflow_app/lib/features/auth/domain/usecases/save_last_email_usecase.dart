import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class SaveLastEmailUseCase implements UseCase<void, String> {
  final AuthRepository repository;

  SaveLastEmailUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(String email) async {
    return await repository.saveLastEmail(email);
  }
}

