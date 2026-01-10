import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/auth/domain/repositories/auth_repository.dart';

class ResetPasswordUseCase implements UseCase<void, ResetPasswordParams> {
  final AuthRepository repository;

  ResetPasswordUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(ResetPasswordParams params) async {
    return await repository.resetPassword(params.token, params.password);
  }
}

class ResetPasswordParams extends Equatable {
  final String token;
  final String password;

  const ResetPasswordParams({
    required this.token,
    required this.password,
  });

  @override
  List<Object> get props => [token, password];
}
