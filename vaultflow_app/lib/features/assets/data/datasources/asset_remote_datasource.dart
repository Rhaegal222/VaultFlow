import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/assets/data/models/asset_model.dart';

abstract class AssetRemoteDataSource {
  Future<List<AssetModel>> getAssets();
}

class AssetRemoteDataSourceImpl implements AssetRemoteDataSource {
  final Dio dio;

  AssetRemoteDataSourceImpl({required this.dio});

  @override
  Future<List<AssetModel>> getAssets() async {
    try {
      // Assuming 'assets' endpoint is relative to base URL
      final response = await dio.get('assets');

      if (response.statusCode == 200) {
        final List<dynamic> data = response.data['data'] ?? response.data;
        return data.map((json) => AssetModel.fromJson(json)).toList();
      } else {
        throw ServerException('Failed to load assets: ${response.statusCode}');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(
          e.response?.data['message'] ?? e.message ?? 'Dio error');
    }
  }
}
