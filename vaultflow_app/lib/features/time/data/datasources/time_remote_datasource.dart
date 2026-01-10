import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/time/data/constants/time_endpoints.dart';
import 'package:vaultflow_app/features/time/data/models/time_models.dart';

abstract class TimeRemoteDataSource {
  Future<TimeState> fetchTimeState();
  Future<TimeDetailed> fetchTimeDetailed();
  Future<TimeCompareResult> compareTime(DateTime clientTime);
  Future<TimeHealth> fetchHealth();
}

class TimeRemoteDataSourceImpl implements TimeRemoteDataSource {
  final Dio dio;

  TimeRemoteDataSourceImpl({required this.dio});

  @override
  Future<TimeState> fetchTimeState() async {
    try {
      final response = await dio.get(TimeEndpoints.base);
      final data = response.data['data'];
      return TimeState.fromJson(data);
    } on DioException catch (e) {
      throw ServerException(e.message ?? 'Unknown error');
    }
  }

  @override
  Future<TimeDetailed> fetchTimeDetailed() async {
    try {
      final response = await dio.get(TimeEndpoints.detailed);
      final data = response.data['data'];
      return TimeDetailed.fromJson(data);
    } on DioException catch (e) {
      throw ServerException(e.message ?? 'Unknown error');
    }
  }

  @override
  Future<TimeCompareResult> compareTime(DateTime clientTime) async {
    try {
      final iso = clientTime.toUtc().toIso8601String();
      final response = await dio.post(
        TimeEndpoints.compare,
        data: {'client_time': iso},
      );

      final body = response.data;
      if (body is Map<String, dynamic> && body.containsKey('data')) {
        return TimeCompareResult.fromJson(body['data']);
      }
      return TimeCompareResult.fromJson(body);
    } on DioException catch (e) {
      throw ServerException(e.message ?? 'Unknown error');
    }
  }

  @override
  Future<TimeHealth> fetchHealth() async {
    try {
      final response = await dio.get(TimeEndpoints.health);
      final data = response.data['data'];
      return TimeHealth.fromJson(data);
    } on DioException catch (e) {
      throw ServerException(e.message ?? 'Unknown error');
    }
  }
}

