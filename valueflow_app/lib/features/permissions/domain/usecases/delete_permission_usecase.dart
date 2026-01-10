import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/permissions/domain/repositories/permission_repository.dart';

class DeletePermissionUseCase implements UseCase<void, int> {
  final PermissionRepository repository;

  DeletePermissionUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(int params) async {
    return await repository.deletePermission(params);
  }
}
