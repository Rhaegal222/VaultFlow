import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class Verify2FAUseCase implements UseCase<UserEntity, Verify2FAParams> {
  final AuthRepository repository;

  Verify2FAUseCase(this.repository);

  @override
  Future<Either<Failure, UserEntity>> call(Verify2FAParams params) async {
    return await repository.verify2FA(params.code, params.token);
  }
}

class Verify2FAParams extends Equatable {
  final String code;
  final String token;

  const Verify2FAParams({required this.code, required this.token});

  @override
  List<Object> get props => [code, token];
}

