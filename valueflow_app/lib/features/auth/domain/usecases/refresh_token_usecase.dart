import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/auth/domain/entities/token_entity.dart';
import 'package:kmsmobile/features/auth/domain/repositories/auth_repository.dart';

class RefreshTokenUseCase implements UseCase<TokenEntity, NoParams> {
  final AuthRepository repository;

  RefreshTokenUseCase(this.repository);

  @override
  Future<Either<Failure, TokenEntity>> call(NoParams params) async {
    return await repository.refreshToken();
  }
}
