import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/auth/domain/entities/auth_result_entity.dart';
import 'package:kmsmobile/features/auth/domain/repositories/auth_repository.dart';
import 'package:equatable/equatable.dart';

class LoginUseCase implements UseCase<AuthResultEntity, LoginParams> {
  final AuthRepository repository;

  LoginUseCase(this.repository);

  @override
  Future<Either<Failure, AuthResultEntity>> call(LoginParams params) async {
    return await repository.login(
        params.email, params.password, params.deviceName, params.deviceId);
  }
}

class LoginParams extends Equatable {
  final String email;
  final String password;
  final String deviceName;
  final String deviceId;

  const LoginParams({
    required this.email,
    required this.password,
    required this.deviceName,
    required this.deviceId,
  });

  @override
  List<Object> get props => [email, password, deviceName, deviceId];
}
