import 'package:dio/dio.dart';
import 'package:vaultflow/core/error/exception.dart';
import 'package:vaultflow/core/logging/domain/usecases/log_message_usecase.dart';

abstract class SyncRemoteDataSource {
  Future<Map<String, dynamic>> pushData(Map<String, dynamic> data);
  Future<Map<String, dynamic>> pullData(DateTime? lastSync);
}

class SyncRemoteDataSourceImpl implements SyncRemoteDataSource {
  final Dio dio;

  SyncRemoteDataSourceImpl({
    required this.dio,
    required LogMessageUseCase logger,
  });

  @override
  Future<Map<String, dynamic>> pushData(Map<String, dynamic> data) async {
    try {
      final response = await dio.post('/sync/push', data: data);
      return response.data;
    } on DioException catch (e) {
      throw ServerException(e.message ?? 'Sync Push Failed');
    }
  }

  @override
  Future<Map<String, dynamic>> pullData(DateTime? lastSync) async {
    try {
      final response = await dio.get('/sync/pull', queryParameters: {
        'last_sync': lastSync?.toIso8601String(),
      });
      return response.data;
    } on DioException catch (e) {
      throw ServerException(e.message ?? 'Sync Pull Failed');
    }
  }
}
