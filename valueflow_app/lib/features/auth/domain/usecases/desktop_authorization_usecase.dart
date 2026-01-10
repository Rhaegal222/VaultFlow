import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/auth/domain/repositories/auth_repository.dart';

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
