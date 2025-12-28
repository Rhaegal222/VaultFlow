import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/core/usecases/usecase.dart';
import 'package:vaultflow/features/auth/domain/repositories/auth_repository.dart';

class GetLastEmailUseCase implements UseCase<String?, NoParams> {
  final AuthRepository repository;

  GetLastEmailUseCase(this.repository);

  @override
  Future<Either<Failure, String?>> call(NoParams params) async {
    return await repository.getLastEmail();
  }
}
