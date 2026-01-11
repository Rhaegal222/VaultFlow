import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import '../models/smart_capture_model.dart';

abstract class SmartCaptureRemoteDataSource {
  Future<SmartCaptureResponseModel> process(String text, {String? language});
}

class SmartCaptureRemoteDataSourceImpl implements SmartCaptureRemoteDataSource {
  final Dio client;

  SmartCaptureRemoteDataSourceImpl({required this.client});

  @override
  Future<SmartCaptureResponseModel> process(String text,
      {String? language}) async {
    try {
      final response = await client.post(
        '/api/v1/smart-capture',
        data: {
          'text': text,
          if (language != null) 'language': language,
        },
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        return SmartCaptureResponseModel.fromJson(response.data);
      } else if (response.statusCode == 422) {
        final errorMessage = response.data['error'] ??
            response.data['message'] ??
            'Elaborazione non riuscita';
        return SmartCaptureResponseModel(
          success: false,
          message: errorMessage,
          error: errorMessage,
        );
      } else {
        throw ServerException('SmartCapture failed: ${response.statusCode}');
      }
    } on DioException catch (e) {
      throw ServerException(
          e.response?.data?['message'] ?? 'Errore di connessione');
    }
  }
}
