import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';

class ServerUnreachableInterceptor extends Interceptor {
  // Circuit Breaker State
  static int _failureCount = 0;
  static const int _threshold = 3;
  static bool _hasReportedIssue = false;
  static bool get isCircuitOpen => _failureCount >= _threshold;

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    // Check if we should block the request
    final forceRefresh = options.extra['force_refresh'] == true;

    if (isCircuitOpen && !forceRefresh) {
      debugPrint(
          '🛑 [ServerUnreachableInterceptor] Circuit Breaker OPEN. Blocking request: ${options.uri}');

      // Fail immediately with a connection error
      // Mark this as a circuit breaker block so we don't count it in onError
      final error = DioException(
        requestOptions: options,
        type: DioExceptionType.cancel,
        error: 'Circuit Breaker Open: Offline Mode Active',
        message: 'Circuit Breaker Open: Offline Mode Active',
      );

      return handler.reject(error, true);
    }

    super.onRequest(options, handler);
  }

  @override
  void onResponse(Response response, ResponseInterceptorHandler handler) {
    // Successful response resets the failure count
    if (_failureCount > 0) {
      debugPrint(
          '✅ [ServerUnreachableInterceptor] Request succeeded. Resetting failure count (was $_failureCount).');
      _failureCount = 0;
      _hasReportedIssue = false;
    }
    super.onResponse(response, handler);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    // Only count actual network/server errors, not logical 4xx errors (except 408 maybe?)
    // _isServerUnreachable checks for timeouts, connection errors, 503.
    // Don't count circuit breaker blocks (DioExceptionType.cancel)
    if (_isServerUnreachable(err) && err.type != DioExceptionType.cancel) {
      _failureCount++;
      debugPrint(
          '⚠️ [ServerUnreachableInterceptor] Connection issue detected. Failure count: $_failureCount/$_threshold');

      // Report ONLY when threshold is first reached
      if (isCircuitOpen && !_hasReportedIssue) {
        debugPrint(
            '🚨 [ServerUnreachableInterceptor] Threshold reached. Circuit Breaker OPEN. Reporting to SystemHealthCubit.');
        _hasReportedIssue = true;

        // Report issue to SystemHealthCubit.
        // AppRouter listens to this and will redirect to Routes.errorServerUnreachable
        // ALWAYS report when circuit breaker is open, even if suppressGlobalError is set
        // because server unreachability is ALWAYS a global issue
        GetIt.I<SystemHealthCubit>().reportIssue('server_unreachable');
      }
    } else {
      // If it's a 401/403/404/500(generic), it's a response from server, so we are connected.
      // Reset failure count AND hasReportedIssue
      // Yes, if we got a response, even an error response, the server is reachable.
      if (_failureCount > 0) {
        debugPrint(
            '✅ [ServerUnreachableInterceptor] Server responded with error (${err.response?.statusCode}). Resetting failure count.');
        _failureCount = 0;
        _hasReportedIssue = false; // Also reset issue flag
      }
    }

    // Always pass the error down
    handler.next(err);
  }

  bool _isServerUnreachable(DioException err) {
    // 1. Connection Timeouts
    if (err.type == DioExceptionType.connectionTimeout ||
        err.type == DioExceptionType.sendTimeout ||
        err.type == DioExceptionType.receiveTimeout) {
      return true;
    }

    // 2. Connection Errors (SocketException, etc.)
    if (err.type == DioExceptionType.connectionError) {
      return true;
    }

    // 3. Unknown errors that are likely network related (e.g. DNS resolution failed)
    if (err.type == DioExceptionType.unknown) {
      // Check if it's a socket exception wrapped
      if (err.error.toString().contains('SocketException')) {
        return true;
      }
    }

    // 4. Specific HTTP Status Codes (503 Service Unavailable)
    if (err.response?.statusCode == 503) {
      return true;
    }

    return false;
  }
}

