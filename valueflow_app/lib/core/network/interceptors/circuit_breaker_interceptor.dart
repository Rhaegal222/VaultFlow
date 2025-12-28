import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

/// Circuit Breaker Interceptor
///
/// Implements the Circuit Breaker pattern to prevent cascading failures.
/// It monitors 5xx errors and opens the circuit if the failure threshold is exceeded.
class CircuitBreakerInterceptor extends Interceptor {
  static const _kThreshold = 0.5; // 50%
  static const _kWindowSize = 30; // 30 seconds
  static const _kMinRequests = 10; // Minimum requests to trigger
  static const _kResetTimeout = 60; // 60 seconds to try closing

  // Simplified state management
  bool _isOpen = false;
  DateTime? _lastOpenTime;

  // Rolling window of requests (timestamp, isFailure)
  final List<({DateTime time, bool isFailure})> _requests = [];

  bool get isOpen => _isOpen;

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    if (_isOpen) {
      if (_lastOpenTime != null &&
          DateTime.now().difference(_lastOpenTime!).inSeconds >
              _kResetTimeout) {
        // Half-open: Allow one request to pass (this one)
        // In a real implementation we'd let only one through, here we simplify.
        debugPrint('🛡️ [CircuitBreaker] Half-Open: Testing connection...');
      } else {
        debugPrint(
            '🛡️ [CircuitBreaker] Circuit is OPEN. Blocking request to ${options.path}');
        return handler.reject(
          DioException(
            requestOptions: options,
            type: DioExceptionType.unknown,
            error: 'CircuitBreaker: Service Temporarily Unavailable',
            message:
                'The service is currently unavailable causing the circuit to be open.',
          ),
        );
      }
    }
    super.onRequest(options, handler);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    _recordRequest(isFailure: _isFailure(err));
    _checkCircuit();
    super.onError(err, handler);
  }

  @override
  void onResponse(Response response, ResponseInterceptorHandler handler) {
    _recordRequest(isFailure: false);

    // If we were half-open/open and got success, close it
    if (_isOpen) {
      debugPrint('🛡️ [CircuitBreaker] Closing circuit due to success.');
      _isOpen = false;
      _lastOpenTime = null;
    }

    super.onResponse(response, handler);
  }

  bool _isFailure(DioException err) {
    // 5xx are failures
    if (err.response != null) {
      final statusCode = err.response?.statusCode;
      if (statusCode != null && statusCode >= 500 && statusCode < 600) {
        return true;
      }
    }
    // Network errors are failures if we want aggressive breaking,
    // usually checked in Retry logic. Here Protocol says "SERVER_5XX -> COUNT_FAILURE"
    return false;
  }

  void _recordRequest({required bool isFailure}) {
    final now = DateTime.now();
    _requests.add((time: now, isFailure: isFailure));

    // Prune old requests
    _requests
        .removeWhere((r) => now.difference(r.time).inSeconds > _kWindowSize);
  }

  void _checkCircuit() {
    if (_requests.length < _kMinRequests) return;

    final failures = _requests.where((r) => r.isFailure).length;
    final failureRate = failures / _requests.length;

    if (failureRate >= _kThreshold && !_isOpen) {
      _isOpen = true;
      _lastOpenTime = DateTime.now();
      debugPrint(
          '🛡️ [CircuitBreaker] OPENED! Failure rate: ${(failureRate * 100).toStringAsFixed(1)}%');
    }
  }
}
