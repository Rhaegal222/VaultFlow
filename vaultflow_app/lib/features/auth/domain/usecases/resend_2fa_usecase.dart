import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class Resend2FAUseCase implements UseCase<void, String> {
  final AuthRepository repository;

  Resend2FAUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(String token) async {
    return await repository.resend2FA(token);
  }
}

