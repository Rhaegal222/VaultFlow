import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/repositories/permission_repository.dart';

class UpdatePermissionUseCase implements UseCase<void, UpdatePermissionParams> {
  final PermissionRepository repository;

  UpdatePermissionUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(UpdatePermissionParams params) async {
    return await repository.updatePermission(params.id, params.payload);
  }
}

class UpdatePermissionParams {
  final int id;
  final Map<String, dynamic> payload;

  const UpdatePermissionParams({required this.id, required this.payload});
}

