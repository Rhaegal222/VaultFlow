import 'package:dio/dio.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/activities/data/constants/activities_endpoints.dart';
import 'package:vaultflow_app/features/activities/data/datasources/activities_remote_datasource.dart';
import 'package:vaultflow_app/features/activities/data/models/activities_bootstrap_model.dart';
import 'package:vaultflow_app/features/activities/data/models/activity_model.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_bootstrap_entity.dart';

class ActivitiesRemoteDataSourceImpl implements ActivitiesRemoteDataSource {
  final Dio dio;

  ActivitiesRemoteDataSourceImpl({required this.dio});

  @override
  Future<PaginatedResult<ActivityModel>> getActivities({
    String? search,
    DateTime? from,
    DateTime? to,
    List<int>? responsabili,
    int? dipendente,
    List<int>? stati,
    List<int>? settori,
    List<int>? aziende,
    List<int>? aziendeEsterne,
    List<int>? tipos,
    List<int>? tipologias,
    bool? ignoreDate,
    String? sort,
    String? cursor,
  }) async {
    final queryParameters = <String, dynamic>{};

    if (search != null && search.isNotEmpty) queryParameters['search'] = search;
    if (from != null) {
      // Normalize to start of day (00:00:00)
      final startOfDay = DateTime(from.year, from.month, from.day);
      queryParameters['from'] = startOfDay.toIso8601String();
    }
    if (to != null) {
      // Normalize to end of day (23:59:59)
      final endOfDay = DateTime(to.year, to.month, to.day, 23, 59, 59);
      queryParameters['to'] = endOfDay.toIso8601String();
    }
    if (responsabili != null && responsabili.isNotEmpty) {
      queryParameters['responsabili'] = responsabili;
    }
    if (dipendente != null) {
      queryParameters['dipendente'] = dipendente;
    }
    if (stati != null && stati.isNotEmpty) {
      queryParameters['stati'] = stati;
    }
    if (settori != null && settori.isNotEmpty) {
      queryParameters['settori'] = settori;
    }
    if (aziende != null && aziende.isNotEmpty) {
      queryParameters['aziende'] = aziende;
    }
    if (aziendeEsterne != null && aziendeEsterne.isNotEmpty) {
      queryParameters['aziendeEsterne'] = aziendeEsterne;
    }
    if (tipos != null && tipos.isNotEmpty) queryParameters['tipos'] = tipos;
    if (tipologias != null && tipologias.isNotEmpty)
      queryParameters['tipologias'] = tipologias;
    if (ignoreDate != null) queryParameters['ignore_date'] = ignoreDate ? 1 : 0;
    if (sort != null) queryParameters['sort'] = sort;
    if (cursor != null) queryParameters['cursor'] = cursor;

    try {
      final response = await dio.get(
        ActivitiesEndpoints.list,
        queryParameters: queryParameters,
        options: Options(listFormat: ListFormat.multiCompatible),
      );

      if (response.statusCode == 200) {
        final data = response.data['data'];
        final List<dynamic> items = data['data'] ?? [];
        final String? nextCursor = data['next_cursor'];

        final activities =
            items.map((json) => ActivityModel.fromJson(json)).toList();

        return PaginatedResult(
          items: activities,
          nextCursor: nextCursor,
        );
      } else {
        throw ServerException(
            'Failed to load activities: ${response.statusCode}');
      }
    } on DioException catch (e) {
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Error fetching activities');
    } catch (e) {
      throw ServerException('Error fetching activities: $e');
    }
  }

  @override
  Future<ActivitiesBootstrapEntity> getBootstrap() async {
    try {
      final response = await dio.get(ActivitiesEndpoints.bootstrap);

      if (response.statusCode == 200) {
        return ActivitiesBootstrapModel.fromJson(response.data['data']);
      } else {
        throw ServerException(
            'Failed to load bootstrap data: ${response.statusCode}');
      }
    } on DioException catch (e) {
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Error fetching bootstrap data');
    } catch (e) {
      throw ServerException('Error fetching bootstrap data: $e');
    }
  }

  @override
  Future<ActivityModel> getActivityById(int id) async {
    try {
      // Note: The backend route is defined as POST for retrieving a single activity
      final response = await dio.post(ActivitiesEndpoints.detail(id));

      if (response.statusCode == 200) {
        return ActivityModel.fromJson(response.data['data']);
      } else {
        throw ServerException(
            'Failed to load activity $id: ${response.statusCode}');
      }
    } on DioException catch (e) {
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Error fetching activity $id');
    } catch (e) {
      throw ServerException('Error fetching activity $id: $e');
    }
  }
}

