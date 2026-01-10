import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/features/permissions/data/models/permission_model.dart';

abstract class PermissionRemoteDataSource {
  Future<PaginatedResult<PermissionModel>> getMyPermissions({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
  });

  Future<PaginatedResult<PermissionModel>> getEmployeePermissions({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
    bool directCollaboratorsOnly = false,
  });

  Future<void> createPermission(Map<String, dynamic> payload);

  Future<void> deletePermission(int id);

  Future<void> updatePermission(int id, Map<String, dynamic> payload);

  Future<void> approvePermission(int id);

  Future<void> rejectPermission(int id);

  Future<void> uploadCertificate({
    required int permissionId,
    required String fileName,
    required String base64,
  });
}

