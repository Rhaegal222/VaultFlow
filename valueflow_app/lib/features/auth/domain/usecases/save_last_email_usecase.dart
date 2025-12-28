import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/core/usecases/usecase.dart';
import 'package:vaultflow/features/auth/domain/repositories/auth_repository.dart';

class SaveLastEmailUseCase implements UseCase<void, String> {
  final AuthRepository repository;

  SaveLastEmailUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(String email) async {
    return await repository.saveLastEmail(email);
  }
}
