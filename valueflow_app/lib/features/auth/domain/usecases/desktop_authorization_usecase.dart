import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/core/usecases/usecase.dart';
import 'package:vaultflow/features/auth/domain/repositories/auth_repository.dart';

class DesktopAuthorizationUseCase
    implements UseCase<void, DesktopAuthorizationParams> {
  final AuthRepository repository;

  DesktopAuthorizationUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(DesktopAuthorizationParams params) async {
    return await repository.authorizeDesktopLogin(params.qrCode);
  }
}

class DesktopAuthorizationParams {
  final String qrCode;

  const DesktopAuthorizationParams({required this.qrCode});
}
