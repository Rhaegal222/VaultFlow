import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/permissions/domain/repositories/permission_repository.dart';

class CreatePermissionUseCase implements UseCase<void, Map<String, dynamic>> {
  final PermissionRepository repository;

  CreatePermissionUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(Map<String, dynamic> params) async {
    return await repository.createPermission(params);
  }
}
