import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';

/// Temporary storage for pending requests awaiting response
class _PendingRequest {
  final String method;
  final String uri;
  final Map<String, dynamic> headers;
  final dynamic body;
  final DateTime startTime;

  _PendingRequest({
    required this.method,
    required this.uri,
    required this.headers,
    required this.body,
    required this.startTime,
  });
}

/// Logging Interceptor that combines HTTP request + response into single log entry.
class SanitizedLoggingInterceptor extends Interceptor {
  final LogMessageUseCase? _logger;
  final String? _workerName;

  /// Pending requests awaiting response, keyed by request hashCode
  final Map<int, _PendingRequest> _pendingRequests = {};

  /// Creates an interceptor that logs to the persistent logging system.
  /// If [logger] is null, only debugPrint will be used.
  /// If [workerName] is provided, logs will be tagged with it for Worker Logs filtering.
  SanitizedLoggingInterceptor({
    LogMessageUseCase? logger,
    String? workerName,
  })  : _logger = logger,
        _workerName = workerName;

  // Sensitive Fields Blocklist (Protocol V3)
  static const _sensitiveFields = {
    'password',
    'password_confirmation',
    'current_password',
    'token',
    'access_token',
    'refresh_token',
    'authorization',
    'x-auth-token',
    'secret',
    'client_secret',
    'key',
    'api_key',
  };

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    // Store request info for later pairing with response
    _pendingRequests[options.hashCode] = _PendingRequest(
      method: options.method,
      uri: options.uri.toString(),
      headers: Map<String, dynamic>.from(options.headers),
      body: _sanitize(options.data),
      startTime: DateTime.now(),
    );

    if (kDebugMode) {
      debugPrint('[HTTP] ${options.method} ${options.uri}');
      debugPrint('   Headers: ${options.headers}');
      if (options.data != null) {
        debugPrint('   Body: ${_sanitize(options.data)}');
      }
    }

    super.onRequest(options, handler);
  }

  // ... (onResponse and onError remain largely same structure, but dependent on _sanitize)

  @override
  void onResponse(Response response, ResponseInterceptorHandler handler) {
    final requestOptions = response.requestOptions;
    final pending = _pendingRequests.remove(requestOptions.hashCode);

    // Extract API path for clean display
    final uri = requestOptions.uri;
    final apiPath = uri.path;

    // Build combined message: [HTTP] METHOD /path [STATUS]
    final message =
        '[HTTP] ${requestOptions.method} $apiPath [${response.statusCode}]';

    if (kDebugMode) {
      debugPrint(message);
      debugPrint('   Response: ${_sanitize(response.data)}');
    }

    // Build combined data with request and response
    final combinedData = <String, dynamic>{
      'request': {
        'method': pending?.method ?? requestOptions.method,
        'uri': pending?.uri ?? uri.toString(),
        if (pending?.headers.isNotEmpty == true) 'headers': pending!.headers,
        if (pending?.body != null) 'body': pending!.body,
      },
      'response': {
        'statusCode': response.statusCode,
        'body': _sanitize(response.data),
      },
    };

    // Log combined entry
    _logMessage(
      message: message,
      level: LogLevel.info,
      data: combinedData,
    );

    super.onResponse(response, handler);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    final requestOptions = err.requestOptions;
    final pending = _pendingRequests.remove(requestOptions.hashCode);

    // Extract response info
    final statusCode = err.response?.statusCode;
    final responseData = err.response?.data;

    // Extract API path
    final uri = requestOptions.uri;
    final apiPath = uri.path;

    // Build message: [HTTP] METHOD /path [STATUS] or [HTTP] METHOD /path [ERROR]
    final statusPart = statusCode != null ? '[$statusCode]' : '[ERROR]';
    final message = '[HTTP] ${requestOptions.method} $apiPath $statusPart';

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
      debugPrint(
          '   err.response: ${err.response != null ? "present" : "NULL"}');
      debugPrint('   statusCode: $statusCode');
      debugPrint('   responseData type: ${responseData?.runtimeType}');
      debugPrint('   responseData: $responseData');
      if (serverMessage != null) debugPrint('   Server: $serverMessage');
    }

    // Build combined data with request and error response
    final combinedData = <String, dynamic>{
      'request': {
        'method': pending?.method ?? requestOptions.method,
        'uri': pending?.uri ?? uri.toString(),
        if (pending?.headers.isNotEmpty == true) 'headers': pending!.headers,
        if (pending?.body != null) 'body': pending!.body,
      },
      'response': {
        if (statusCode != null) 'statusCode': statusCode,
        if (serverMessage != null) 'message': serverMessage,
        if (errorCode != null) 'code': errorCode,
        if (responseData != null) 'body': _sanitize(responseData),
        // Always include error info when response is empty
        if (responseData == null && statusCode == null) ...{
          'errorType': err.type.name,
          'errorMessage': err.message ?? 'Unknown error',
        },
      },
    };

    // Log combined entry with error level
    _logMessage(
      message: message,
      level: LogLevel.error,
      data: combinedData,
      error: serverMessage ?? err.message,
    );

    super.onError(err, handler);
  }

  void _logMessage({
    required String message,
    required LogLevel level,
    Map<String, dynamic>? data,
    Object? error,
  }) {
    _logger?.call(LogEntry(
      message: message,
      level: level,
      category: 'HTTP',
      timestamp: DateTime.now(),
      data: data,
      error: error,
      workerName: _workerName,
      origin: _workerName != null ? LogOrigin.worker : LogOrigin.app,
    ));
  }

  dynamic _sanitize(dynamic data) {
    if (data == null) return null;

    if (data is Map<String, dynamic>) {
      final sanitized = <String, dynamic>{};
      data.forEach((key, value) {
        final lowerKey = key.toLowerCase();
        // Check if any sensitive keyword is contained in the key
        if (_sensitiveFields.any((field) => lowerKey.contains(field))) {
          sanitized[key] = '***';
        } else {
          sanitized[key] = _sanitize(value);
        }
      });
      return sanitized;
    } else if (data is List) {
      return data.map((e) => _sanitize(e)).toList();
    }
    return data;
  }
}

