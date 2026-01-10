import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';

/// Interceptor that maps raw DioExceptions to cleaner domain exceptions
/// or standardized ApiErrors if possible.
///
/// Also logs HTTP errors to ensure they're captured before exceptions are thrown.
class ErrorMappingInterceptor extends Interceptor {
  final LogMessageUseCase? _logger;
  final String? _workerName;

  ErrorMappingInterceptor({
    LogMessageUseCase? logger,
    String? workerName,
  })  : _logger = logger,
        _workerName = workerName;

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    final requestOptions = err.requestOptions;
    final statusCode = err.response?.statusCode;
    final responseData = err.response?.data;
    final apiPath = requestOptions.uri.path;

    // Build message for logging
    final statusPart = statusCode != null ? '[$statusCode]' : '[ERROR]';
    final message = '[HTTP] ${requestOptions.method} $apiPath $statusPart';

    debugPrint('🔴 [ErrorMappingInterceptor] onError called: $message');
    debugPrint(
        '🔴 [ErrorMappingInterceptor] logger: ${_logger != null ? "present" : "NULL"}');
    debugPrint('🔴 [ErrorMappingInterceptor] workerName: $_workerName');

    // Log the HTTP error BEFORE potentially throwing
    _logHttpError(
      message: message,
      requestOptions: requestOptions,
      statusCode: statusCode,
      responseData: responseData,
      err: err,
    );

    // Handle business rule errors (422, 409)
    if (err.response != null &&
        (err.response!.statusCode == 422 || err.response!.statusCode == 409)) {
      final data = err.response!.data;
      String errorMessage = 'Violazione regola di business';
      String? code;
      String? uiMessageKey;

      if (data is Map<String, dynamic>) {
        errorMessage = data['message']?.toString() ?? errorMessage;
        code = data['code']?.toString();
      }

      debugPrint(
          '🗺️ [ErrorMapping] Mapping ${err.response!.statusCode} to BusinessRuleException: $errorMessage (Code: $code)');

      // Throw the BusinessRuleException
      throw BusinessRuleException(errorMessage,
          code: code, uiMessageKey: uiMessageKey);
    }

    debugPrint('🗺️ [ErrorMapping] Processing ${err.type} - ${err.message}');

    super.onError(err, handler);
  }

  void _logHttpError({
    required String message,
    required RequestOptions requestOptions,
    int? statusCode,
    dynamic responseData,
    required DioException err,
  }) {
    // Extract server error details
    String? serverMessage;
    String? errorCode;
    if (responseData is Map) {
      serverMessage = responseData['message']?.toString() ??
          responseData['error']?.toString();
      errorCode = responseData['code']?.toString();
    }

    if (kDebugMode) {
      debugPrint(message);
      if (statusCode != null) debugPrint('   Status: $statusCode');
      if (responseData != null) debugPrint('   Body: $responseData');
    }

    // Build request info (sanitize headers)
    final sanitizedHeaders = <String, dynamic>{};
    requestOptions.headers.forEach((key, value) {
      if (key.toLowerCase().contains('authorization') ||
          key.toLowerCase().contains('token')) {
        sanitizedHeaders[key] = '***';
      } else {
        sanitizedHeaders[key] = value;
      }
    });

    // Build combined data with request and error response
    final combinedData = <String, dynamic>{
      'request': {
        'method': requestOptions.method,
        'uri': requestOptions.uri.toString(),
        if (sanitizedHeaders.isNotEmpty) 'headers': sanitizedHeaders,
        if (requestOptions.data != null) 'body': requestOptions.data,
      },
      'response': {
        if (statusCode != null) 'statusCode': statusCode,
        if (serverMessage != null) 'message': serverMessage,
        if (errorCode != null) 'code': errorCode,
        if (responseData != null) 'body': responseData,
        // Include error info when response is empty
        if (responseData == null && statusCode == null) ...{
          'errorType': err.type.name,
          'errorMessage': err.message ?? 'Unknown error',
        },
      },
    };

    // Log the error with ERROR level
    _logger?.call(LogEntry(
      message: message,
      level: LogLevel.error,
      category: 'HTTP',
      timestamp: DateTime.now(),
      data: combinedData,
      error: serverMessage ?? err.message,
      workerName: _workerName,
      origin: _workerName != null ? LogOrigin.worker : LogOrigin.app,
    ));
  }
}

