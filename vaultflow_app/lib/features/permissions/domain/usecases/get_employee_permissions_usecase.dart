import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/repositories/permission_repository.dart';

class GetEmployeePermissionsUseCase {
  final PermissionRepository repository;

  GetEmployeePermissionsUseCase(this.repository);

  Future<Either<Failure, PaginatedResult<Permission>>> call({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
    bool directCollaboratorsOnly = false,
  }) async {
    return await repository.getEmployeePermissions(
      status: status,
      from: from,
      to: to,
      showPast: showPast,
      search: search,
      sort: sort,
      cursor: cursor,
      directCollaboratorsOnly: directCollaboratorsOnly,
    );
  }
}

