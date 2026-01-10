// Position Remote Data Source Implementation
//
// Implements remote position data operations using Dio

import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/timestamp/data/constants/timestamp_endpoints.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/position_remote_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/models/position_model.dart';

import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

/// Implementation of PositionRemoteDataSource using Dio
class PositionRemoteDataSourceImpl implements PositionRemoteDataSource {
  final Dio dio;
  final LogMessageUseCase _logger;

  PositionRemoteDataSourceImpl({
    required this.dio,
    required LogMessageUseCase logger,
  }) : _logger = logger;

  @override
  Future<PositionModel> savePosition(PositionModel position) async {
    try {
      final body = {
        'position': position.toJson(),
      };

      final response = await dio.post(
        TimestampEndpoints.position,
        data: body,
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final body = response.data as Map<String, dynamic>;
        final data =
            body['data'] != null ? body['data'] as Map<String, dynamic> : body;
        // Server returns the saved position with ID
        return PositionModel.fromJson(data);
      }

      throw ServerException('Failed to save position: ${response.statusCode}');
    } on DioException catch (e) {
      // Log detailed error for debugging
      _logger.error(
        'DioException: type=${e.type}, message=${e.message}, error=${e.error}',
        tag: 'PositionRemoteDataSource',
        error: e,
        loggerName: 'Timestamp',
      );
      if (e.response != null) {
        _logger.debug(
          'Response: ${e.response?.statusCode} ${e.response?.data}',
          tag: 'PositionRemoteDataSource',
          loggerName: 'Timestamp',
        );
      }

      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        throw NetworkException('Connection timeout');
      }
      if (e.type == DioExceptionType.connectionError) {
        throw NetworkException('No internet connection');
      }

      // Extract error message from response
      final errorMessage = _extractErrorMessage(e);
      throw ServerException(errorMessage);
    } catch (e, stack) {
      _logger.error(
        'Unexpected error: $e',
        tag: 'PositionRemoteDataSource',
        error: e,
        stackTrace: stack,
        loggerName: 'Timestamp',
      );
      throw ServerException('Unexpected error: $e');
    }
  }

  /// Extract error message from DioException response
  String _extractErrorMessage(DioException e) {
    if (e.response?.data != null) {
      final data = e.response!.data;
      if (data is Map<String, dynamic>) {
        // Try common error message fields
        if (data['message'] != null) return data['message'].toString();
        if (data['error'] != null) return data['error'].toString();
        if (data['msg'] != null) return data['msg'].toString();
      }
    }
    return e.message ?? 'Network error';
  }
}

