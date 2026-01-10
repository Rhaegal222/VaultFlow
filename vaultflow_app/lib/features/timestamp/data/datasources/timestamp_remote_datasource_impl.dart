// Timestamp Remote Data Source Implementation
//
// Implements remote data operations using Dio

import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/timestamp/data/constants/timestamp_endpoints.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_remote_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/models/position_model.dart';
import 'package:vaultflow_app/features/timestamp/data/models/timestamp_state_model.dart';

/// Implementation of TimestampRemoteDataSource using Dio
class TimestampRemoteDataSourceImpl implements TimestampRemoteDataSource {
  final Dio dio;

  TimestampRemoteDataSourceImpl({required this.dio});

  @override
  Future<TimestampStateModel> getState({bool forceRefresh = false}) async {
    try {
      final response = await dio.get(
        TimestampEndpoints.getState,
        options: Options(extra: {
          'suppress_global_error': true,
          'force_refresh': forceRefresh,
        }),
      );

      if (response.statusCode == 200) {
        final responseData = response.data as Map<String, dynamic>;
        // Extract the 'data' field which contains marcatempo_attivo and marcatempi_giornalieri
        final data = responseData['data'] as Map<String, dynamic>;
        return TimestampStateModel.fromJson(data);
      }

      throw ServerException(
          'Failed to fetch timestamp state: ${response.statusCode}');
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.sendTimeout) {
        throw NetworkException('Connection timeout');
      }
      if (e.type == DioExceptionType.connectionError) {
        throw NetworkException('No internet connection');
      }
      throw ServerException(e.message ?? 'Network error');
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<TimestampStateModel> startTimestamp(PositionModel position) async {
    try {
      final body = {
        'position': position.toJson(),
      };

      final response = await dio.post(
        TimestampEndpoints.start,
        data: body,
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final responseData = response.data as Map<String, dynamic>;
        // Extract the 'data' field which contains marcatempo_attivo and marcatempi_giornalieri
        final data = responseData['data'] as Map<String, dynamic>;
        return TimestampStateModel.fromJson(data);
      }

      throw ServerException(
          'Failed to start timestamp: ${response.statusCode}');
    } on DioException catch (e) {
      if (e.error is BusinessRuleException) {
        throw e.error as BusinessRuleException;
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
      throw ServerException(errorMessage, statusCode: e.response?.statusCode);
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<TimestampStateModel> stopTimestamp(PositionModel position,
      {String? justification}) async {
    try {
      final body = {
        'position': position.toJson(),
        if (justification != null) 'giustificazione': justification,
      };

      final response = await dio.post(
        TimestampEndpoints.stop,
        data: body,
      );

      if (response.statusCode == 200) {
        final responseData = response.data as Map<String, dynamic>;
        // Extract the 'data' field which contains marcatempo_attivo and marcatempi_giornalieri
        final data = responseData['data'] as Map<String, dynamic>;
        return TimestampStateModel.fromJson(data);
      }

      throw ServerException('Failed to stop timestamp: ${response.statusCode}');
    } on DioException catch (e) {
      if (e.error is BusinessRuleException) {
        throw e.error as BusinessRuleException;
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
      throw ServerException(errorMessage, statusCode: e.response?.statusCode);
    } on BusinessRuleException {
      rethrow;
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<TimestampStateModel> saveJustification(String reason) async {
    try {
      final body = {
        'giustificazione': reason,
      };

      final response = await dio.post(
        TimestampEndpoints.justification,
        data: body,
      );

      if (response.statusCode == 200) {
        final data = response.data as Map<String, dynamic>;
        return TimestampStateModel.fromJson(data);
      }

      throw ServerException(
          'Failed to save justification: ${response.statusCode}');
    } on DioException catch (e) {
      if (e.error is BusinessRuleException) {
        throw e.error as BusinessRuleException;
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
      throw ServerException(errorMessage, statusCode: e.response?.statusCode);
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<Map<String, dynamic>> syncMarcatempi(
      List<Map<String, dynamic>> marcatempi) async {
    try {
      // Format with milliseconds (3 decimals) to match backend: Y-m-d\TH:i:s.v\Z
      final now = DateTime.now().toUtc();
      final millisStr = now.millisecond.toString().padLeft(3, '0');
      final clientTimestamp = '${now.year.toString().padLeft(4, '0')}-'
          '${now.month.toString().padLeft(2, '0')}-'
          '${now.day.toString().padLeft(2, '0')}T'
          '${now.hour.toString().padLeft(2, '0')}:'
          '${now.minute.toString().padLeft(2, '0')}:'
          '${now.second.toString().padLeft(2, '0')}.'
          '${millisStr}Z';

      final body = {
        'client_timestamp': clientTimestamp,
        'marcatempi': marcatempi,
      };

      final response = await dio.post(
        TimestampEndpoints.syncMarcatempi,
        data: body,
      );

      if (response.statusCode == 200) {
        return response.data as Map<String, dynamic>;
      }

      throw ServerException(
          'Failed to sync timestamps: ${response.statusCode}');
    } on DioException catch (e) {
      _handleDioException(e);
      rethrow;
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<Map<String, dynamic>> syncGiustificazioni(
      List<Map<String, dynamic>> giustificazioni) async {
    try {
      final body = {
        'giustificazioni': giustificazioni,
      };

      final response = await dio.post(
        TimestampEndpoints.syncGiustificazioni,
        data: body,
      );

      if (response.statusCode == 200) {
        return response.data as Map<String, dynamic>;
      }

      throw ServerException(
          'Failed to sync justifications: ${response.statusCode}');
    } on DioException catch (e) {
      _handleDioException(e);
      rethrow;
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  @override
  Future<Map<String, dynamic>> syncPosizioni(
      List<Map<String, dynamic>> posizioni) async {
    try {
      final body = {
        'posizioni': posizioni,
      };

      final response = await dio.post(
        TimestampEndpoints.syncPosizioni,
        data: body,
      );

      if (response.statusCode == 200) {
        return response.data as Map<String, dynamic>;
      }

      throw ServerException('Failed to sync positions: ${response.statusCode}');
    } on DioException catch (e) {
      _handleDioException(e);
      rethrow;
    } catch (e) {
      throw ServerException('Unexpected error: $e');
    }
  }

  void _handleDioException(DioException e) {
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

