import 'package:dio/dio.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/permissions/data/datasources/permission_remote_datasource.dart';
import 'package:vaultflow_app/features/permissions/data/models/permission_model.dart';
import 'package:vaultflow_app/features/permissions/data/constants/permissions_endpoints.dart';

class PermissionRemoteDataSourceImpl implements PermissionRemoteDataSource {
  final Dio dio;

  PermissionRemoteDataSourceImpl({required this.dio});

  @override
  Future<PaginatedResult<PermissionModel>> getMyPermissions({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
  }) async {
    try {
      final queryParams = <String, dynamic>{};
      if (status != null) queryParams['status'] = status;
      if (from != null) queryParams['from'] = from;
      if (to != null) queryParams['to'] = to;
      if (showPast) queryParams['show_past'] = 'true';
      if (search != null && search.trim().length >= 2) {
        queryParams['search'] = search;
      }
      if (sort != null) queryParams['sort'] = sort;
      if (cursor != null) queryParams['cursor'] = cursor;

      final response = await dio.get(
        PermissionsEndpoints.list,
        queryParameters: queryParams,
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        final dynamic itemsRaw = data['data'];
        List<dynamic>? items;
        String? nextCursor;

        // Handle standard Laravel Cursor Pagination structure
        if (data.containsKey('pagination') &&
            data['pagination'] is Map<String, dynamic>) {
          final pagination = data['pagination'] as Map<String, dynamic>;
          nextCursor = pagination['next_cursor'] as String?;
        }

        if (itemsRaw is Map<String, dynamic>) {
          // Handle nested data structure if present (legacy or wrapped)
          if (itemsRaw.containsKey('data')) {
            items = itemsRaw['data'] as List<dynamic>?;
          }
          // Fallback: try to find next_cursor in the nested object if not found in root pagination
          if (nextCursor == null && itemsRaw.containsKey('next_cursor')) {
            nextCursor = itemsRaw['next_cursor'] as String?;
          }
        } else if (itemsRaw is List) {
          items = itemsRaw;
        }

        if (items == null) {
          return const PaginatedResult(items: []);
        }

        final permissionModels = items
            .map((json) =>
                PermissionModel.fromJson(json as Map<String, dynamic>))
            .toList();

        return PaginatedResult(
          items: permissionModels,
          nextCursor: nextCursor,
        );
      }

      throw ServerException(
          'Failed to fetch permissions: ${response.statusCode}');
    } on DioException catch (e) {
      final message = (e.response?.data is Map)
          ? (e.response?.data['message'] ?? e.message)
          : e.message;
      throw ServerException(
          message ?? 'Errore di rete (${e.response?.statusCode})');
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<PaginatedResult<PermissionModel>> getEmployeePermissions({
    String? status,
    String? from,
    String? to,
    bool showPast = false,
    String? search,
    String? sort,
    String? cursor,
    bool directCollaboratorsOnly = false,
  }) async {
    try {
      final queryParams = <String, dynamic>{};
      if (status != null) queryParams['status'] = status;
      if (from != null) queryParams['from'] = from;
      if (to != null) queryParams['to'] = to;
      if (showPast) queryParams['show_past'] = 'true';
      if (directCollaboratorsOnly)
        queryParams['direct_collaborators_only'] = 'true';
      if (search != null && search.trim().length >= 2) {
        queryParams['search'] = search;
      }
      if (sort != null) queryParams['sort'] = sort;
      if (cursor != null) queryParams['cursor'] = cursor;

      final response = await dio.get(
        PermissionsEndpoints.employeePermissions,
        queryParameters: queryParams,
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        final dynamic itemsRaw = data['data'];
        List<dynamic>? items;
        String? nextCursor;

        // Handle standard Laravel Cursor Pagination structure
        if (data.containsKey('pagination') &&
            data['pagination'] is Map<String, dynamic>) {
          final pagination = data['pagination'] as Map<String, dynamic>;
          nextCursor = pagination['next_cursor'] as String?;
        }

        if (itemsRaw is Map<String, dynamic>) {
          // Handle nested data structure if present
          if (itemsRaw.containsKey('data')) {
            items = itemsRaw['data'] as List<dynamic>?;
          }
          // Fallback: try to find next_cursor in the nested object
          if (nextCursor == null && itemsRaw.containsKey('next_cursor')) {
            nextCursor = itemsRaw['next_cursor'] as String?;
          }
        } else if (itemsRaw is List) {
          items = itemsRaw;
        }

        if (items == null) {
          return const PaginatedResult(items: []);
        }

        final permissionModels = items
            .map((json) =>
                PermissionModel.fromJson(json as Map<String, dynamic>))
            .toList();

        return PaginatedResult(
          items: permissionModels,
          nextCursor: nextCursor,
        );
      }

      throw ServerException(
          'Failed to fetch employee permissions: ${response.statusCode}');
    } on DioException catch (e) {
      final message = (e.response?.data is Map)
          ? (e.response?.data['message'] ?? e.message)
          : e.message;
      throw ServerException(
          message ?? 'Errore di rete (${e.response?.statusCode})');
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<void> createPermission(Map<String, dynamic> payload) async {
    try {
      final response =
          await dio.post(PermissionsEndpoints.request, data: payload);

      if (response.statusCode != 200 && response.statusCode != 201) {
        throw ServerException(
            'Failed to create permission: ${response.statusCode}');
      }
    } on DioException catch (e) {
      final message = (e.response?.data is Map)
          ? (e.response?.data['message'] ?? e.message)
          : e.message;
      throw ServerException(
          message ?? 'Errore di rete (${e.response?.statusCode})');
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<void> deletePermission(int id) async {
    // Not supported by API yet, but interface requires it.
    // Throwing exception or implementing if endpoint existed.
    throw ServerException('Delete permission not supported');
  }

  @override
  Future<void> updatePermission(int id, Map<String, dynamic> payload) async {
    // Not supported by API yet
    throw ServerException('Update permission not supported');
  }

  @override
  Future<void> approvePermission(int id) async {
    try {
      final response = await dio.post(PermissionsEndpoints.approve(id));

      if (response.statusCode != 200) {
        throw ServerException(
            'Failed to approve permission: ${response.statusCode}');
      }
    } on DioException catch (e) {
      final message = (e.response?.data is Map)
          ? (e.response?.data['message'] ?? e.message)
          : e.message;
      throw ServerException(
          message ?? 'Errore di rete (${e.response?.statusCode})');
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<void> rejectPermission(int id) async {
    try {
      final response = await dio.post(PermissionsEndpoints.deny(id));

      if (response.statusCode != 200) {
        throw ServerException(
            'Failed to reject permission: ${response.statusCode}');
      }
    } on DioException catch (e) {
      final message = (e.response?.data is Map)
          ? (e.response?.data['message'] ?? e.message)
          : e.message;
      throw ServerException(
          message ?? 'Errore di rete (${e.response?.statusCode})');
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<void> uploadCertificate({
    required int permissionId,
    required String fileName,
    required String base64,
  }) async {
    try {
      final body = {
        'file_name': fileName,
        'file_base64': base64,
      };

      final response = await dio.post(
        PermissionsEndpoints.uploadCertificate(permissionId),
        data: body,
      );

      if (response.statusCode != 200) {
        throw ServerException(
            'Failed to upload certificate: ${response.statusCode}');
      }
    } on DioException catch (e) {
      final message = (e.response?.data is Map)
          ? (e.response?.data['message'] ?? e.message)
          : e.message;
      throw ServerException(
          message ?? 'Errore di rete (${e.response?.statusCode})');
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }
}

