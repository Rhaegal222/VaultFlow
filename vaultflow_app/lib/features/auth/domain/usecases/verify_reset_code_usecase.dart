import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class VerifyResetCodeUseCase implements UseCase<String, VerifyResetCodeParams> {
  final AuthRepository repository;

  VerifyResetCodeUseCase(this.repository);

  @override
  Future<Either<Failure, String>> call(VerifyResetCodeParams params) async {
    return await repository.verifyResetCode(params.code, params.token);
  }
}

class VerifyResetCodeParams extends Equatable {
  final String code;
  final String token;

  const VerifyResetCodeParams({required this.code, required this.token});

  @override
  List<Object> get props => [code, token];
}

