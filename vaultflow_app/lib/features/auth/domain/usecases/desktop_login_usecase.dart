import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/entities/auth_result_entity.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class DesktopLoginUseCase
    implements UseCase<AuthResultEntity, DesktopLoginParams> {
  final AuthRepository repository;

  DesktopLoginUseCase(this.repository);

  @override
  Future<Either<Failure, AuthResultEntity>> call(
      DesktopLoginParams params) async {
    return await repository.loginDesktop(params.qrCode);
  }
}

class DesktopLoginParams extends Equatable {
  final String qrCode;

  const DesktopLoginParams({required this.qrCode});

  @override
  List<Object> get props => [qrCode];
}

