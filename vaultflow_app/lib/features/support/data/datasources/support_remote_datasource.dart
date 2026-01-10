import 'package:dio/dio.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/support/data/models/issue_model.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';

/// API endpoints for support feature
class SupportEndpoints {
  static const String issues = 'support/issues';
  static const String issuesMine = 'support/issues/mine';
  static const String issuesManage = 'support/issues/manage';
  static String issueById(int id) => 'support/issues/$id';
  static String issueStatus(int id) => 'support/issues/$id/status';
}

/// Remote data source interface for Support feature
abstract class SupportRemoteDataSource {
  Future<IssueModel> createIssue(IssueModel issue);
  Future<PaginatedResult<IssueModel>> getIssues({
    String? status,
    String? category,
    String? search,
    String? sort,
    String? cursor,
    String? scope,
  });
  Future<IssueModel> getIssueById(int id);
  Future<IssueModel> updateIssueStatus(int id, IssueStatus status);
}

/// Implementation of SupportRemoteDataSource
class SupportRemoteDataSourceImpl implements SupportRemoteDataSource {
  final Dio dio;

  SupportRemoteDataSourceImpl({required this.dio});

  @override
  Future<IssueModel> createIssue(IssueModel issue) async {
    try {
      final response = await dio.post(
        SupportEndpoints.issues,
        data: issue.toJson(),
      );

      final data = response.data['data'] ?? response.data;
      return IssueModel.fromJson(data);
    } on DioException catch (e) {
      throw ServerException(
        e.response?.data?['message'] ??
            'Errore durante la creazione della segnalazione',
      );
    }
  }

  @override
  Future<PaginatedResult<IssueModel>> getIssues({
    String? status,
    String? category,
    String? search,
    String? sort,
    String? cursor,
    String? scope,
  }) async {
    try {
      final queryParams = <String, dynamic>{};
      if (status != null) queryParams['status'] = status;
      if (category != null) queryParams['category'] = category;
      if (search != null && search.isNotEmpty) queryParams['search'] = search;
      if (sort != null) queryParams['sort'] = sort;
      if (cursor != null) queryParams['cursor'] = cursor;
      if (scope != null) queryParams['scope'] = scope;

      final endpoint = scope == 'all'
          ? SupportEndpoints.issuesManage
          : SupportEndpoints.issuesMine;

      final response = await dio.get(
        endpoint,
        queryParameters: queryParams,
      );

      final responseData = response.data;

      // Handle paginated response
      List<IssueModel> items = [];
      String? nextCursor;

      if (responseData is Map<String, dynamic>) {
        // First unwrap 'data' from ResultResponse if present
        final dataPayload = responseData['data'];

        if (dataPayload is Map<String, dynamic>) {
          // Paginated response: data contains items and pagination
          if (dataPayload['data'] is List) {
            items = (dataPayload['data'] as List)
                .map((json) => IssueModel.fromJson(json))
                .toList();
          }
          // Parse pagination.next_cursor
          if (dataPayload['pagination'] is Map) {
            nextCursor = dataPayload['pagination']['next_cursor'];
          }
          // Fallback to direct next_cursor
          nextCursor ??= dataPayload['next_cursor'];
        } else if (dataPayload is List) {
          // Simple list of issues
          items = dataPayload.map((json) => IssueModel.fromJson(json)).toList();
        }
      } else if (responseData is List) {
        items = responseData.map((json) => IssueModel.fromJson(json)).toList();
      }

      return PaginatedResult(
        items: items,
        nextCursor: nextCursor,
      );
    } on DioException catch (e) {
      throw ServerException(
        e.response?.data?['message'] ??
            'Errore durante il recupero delle segnalazioni',
      );
    }
  }

  @override
  Future<IssueModel> getIssueById(int id) async {
    try {
      final response = await dio.get(SupportEndpoints.issueById(id));

      final data = response.data['data'] ?? response.data;
      return IssueModel.fromJson(data);
    } on DioException catch (e) {
      throw ServerException(
        e.response?.data?['message'] ??
            'Errore durante il recupero della segnalazione',
      );
    }
  }

  @override
  Future<IssueModel> updateIssueStatus(int id, IssueStatus status) async {
    try {
      final response = await dio.put(
        SupportEndpoints.issueStatus(id),
        data: {'status': status.value},
      );

      final data = response.data['data'] ?? response.data;
      return IssueModel.fromJson(data);
    } on DioException catch (e) {
      throw ServerException(
        e.response?.data?['message'] ??
            'Errore durante l\'aggiornamento dello stato',
      );
    }
  }
}

