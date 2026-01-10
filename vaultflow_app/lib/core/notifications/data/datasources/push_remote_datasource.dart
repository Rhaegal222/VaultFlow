import 'dart:io' show Platform;

import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/notifications/data/constants/fcm_endpoints.dart';

abstract class PushRemoteDataSource {
  Future<void> registerToken(
    String token, {
    required String deviceId,
    String? deviceName,
    Map<String, dynamic>? deviceInfo,
    String? brand,
    String? model,
    String? osVersion,
    String? appVersion,
    String? buildNumber,
  });
  Future<void> unregisterToken(String deviceId);
}

class PushRemoteDataSourceImpl implements PushRemoteDataSource {
  final Dio _dio;

  PushRemoteDataSourceImpl({required Dio dio}) : _dio = dio;

  String get _platform {
    if (Platform.isIOS) return 'ios';
    if (Platform.isAndroid) return 'android';
    return 'unknown';
  }

  @override
  Future<void> registerToken(
    String token, {
    required String deviceId,
    String? deviceName,
    Map<String, dynamic>? deviceInfo,
    String? brand,
    String? model,
    String? osVersion,
    String? appVersion,
    String? buildNumber,
  }) async {
    try {
      await _dio.post(
        FcmEndpoints.token,
        data: {
          'token': token,
          'device_id': deviceId,
          'device_name': deviceName,
          'platform': _platform,
          'brand': brand,
          'model': model,
          'os_version': osVersion,
          'app_version': appVersion,
          'build_number': buildNumber,
        },
      );
    } on DioException catch (e) {
      throw ServerException(e.message ?? 'Failed to register token');
    }
  }

  @override
  Future<void> unregisterToken(String deviceId) async {
    try {
      await _dio.delete(
        FcmEndpoints.token,
        data: {'device_id': deviceId},
      );
    } on DioException catch (e) {
      throw ServerException(e.message ?? 'Failed to unregister token');
    }
  }
}

