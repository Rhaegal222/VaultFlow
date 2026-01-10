import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class CheckPermissionUseCase implements UseCase<bool, CheckPermissionParams> {
  final AuthRepository repository;

  CheckPermissionUseCase(this.repository);

  @override
  Future<Either<Failure, bool>> call(CheckPermissionParams params) async {
    final userResult = await repository.getCurrentUser();
    return userResult.fold(
      (failure) => Left(failure),
      (user) {
        final hasPermission = user.permissions.contains(params.permission);
        return Right(hasPermission);
      },
    );
  }
}

class CheckPermissionParams extends Equatable {
  final String permission;

  const CheckPermissionParams({required this.permission});

  @override
  List<Object> get props => [permission];
}

