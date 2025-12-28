import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/core/usecases/usecase.dart';
import 'package:vaultflow/features/auth/domain/entities/token_entity.dart';
import 'package:vaultflow/features/auth/domain/repositories/auth_repository.dart';

class RefreshTokenUseCase implements UseCase<TokenEntity, NoParams> {
  final AuthRepository repository;

  RefreshTokenUseCase(this.repository);

  @override
  Future<Either<Failure, TokenEntity>> call(NoParams params) async {
    return await repository.refreshToken();
  }
}
