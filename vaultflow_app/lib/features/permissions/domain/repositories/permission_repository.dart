import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';

abstract class PermissionRepository {
  /// Get current user's permissions
  Future<Either<Failure, PaginatedResult<Permission>>> getMyPermissions({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
  });

  /// Get employees' permissions (for managers/admins)
  Future<Either<Failure, PaginatedResult<Permission>>> getEmployeePermissions({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
    bool directCollaboratorsOnly = false,
  });

  Future<Either<Failure, void>> createPermission(Map<String, dynamic> payload);

  Future<Either<Failure, void>> deletePermission(int id);

  Future<Either<Failure, void>> updatePermission(
      int id, Map<String, dynamic> payload);

  Future<Either<Failure, void>> uploadCertificate({
    required int permissionId,
    required String fileName,
    required String base64,
  });

  Future<Either<Failure, void>> approvePermission(int id);
  Future<Either<Failure, void>> rejectPermission(int id);
}

