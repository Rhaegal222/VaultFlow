import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/version_control/data/constants/version_control_endpoints.dart';
import 'package:vaultflow_app/features/version_control/data/models/app_version_status_model.dart';
import 'dart:io';

abstract class VersionControlRemoteDataSource {
  Future<AppVersionStatusModel> checkAppVersion(String version);
  Future<void> updateAppVersion(String version, String platform);
}

class VersionControlRemoteDataSourceImpl
    implements VersionControlRemoteDataSource {
  final Dio dio;

  VersionControlRemoteDataSourceImpl({required this.dio});

  @override
  Future<AppVersionStatusModel> checkAppVersion(String version) async {
    try {
      final platform = Platform.isAndroid ? 'android' : 'ios';

      // Utilità pubblica definita nel backend
      const endpoint = VersionControlEndpoints.checkUpdate;

      final response = await dio.get(
        endpoint,
        queryParameters: {
          'app_version': version,
          'platform': platform,
        },
      );

      if (response.statusCode == 200) {
        final data = response.data['data'] as Map<String, dynamic>;
        return AppVersionStatusModel.fromJson(data);
      } else {
        throw ServerException('Version check failed: ${response.statusCode}');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Dio error during version check');
    } catch (e) {
      throw ServerException(e.toString());
    }
  }

  @override
  Future<void> updateAppVersion(String version, String platform) async {
    try {
      const endpoint = VersionControlEndpoints.updateVersion;

      await dio.post(
        endpoint,
        data: {
          'app_version': version,
          'platform': platform,
        },
      );
    } on DioException catch (e) {
      // Ignoriamo errori di update, non è critico per l'utente
      // Ma logghiamo se necessario o rilanciamo eccezione se vogliamo gestirla
      // Per ora lasciamo che il chiamante gestisca o ignori
      throw ServerException(
          e.response?.data['message'] ?? e.message ?? 'Update failed');
    }
  }
}

