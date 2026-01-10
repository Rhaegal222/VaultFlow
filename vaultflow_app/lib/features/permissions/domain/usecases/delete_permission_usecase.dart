import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/repositories/permission_repository.dart';

class DeletePermissionUseCase implements UseCase<void, int> {
  final PermissionRepository repository;

  DeletePermissionUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(int params) async {
    return await repository.deletePermission(params);
  }
}

