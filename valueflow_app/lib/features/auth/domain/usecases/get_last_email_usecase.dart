import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/auth/domain/repositories/auth_repository.dart';

class GetLastEmailUseCase implements UseCase<String?, NoParams> {
  final AuthRepository repository;

  GetLastEmailUseCase(this.repository);

  @override
  Future<Either<Failure, String?>> call(NoParams params) async {
    return await repository.getLastEmail();
  }
}
