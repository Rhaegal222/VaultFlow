import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/repositories/permission_repository.dart';

class ApprovePermissionUseCase implements UseCase<void, int> {
  final PermissionRepository repository;

  ApprovePermissionUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(int params) async {
    return await repository.approvePermission(params);
  }
}

