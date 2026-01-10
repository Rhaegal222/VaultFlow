import 'package:dio/dio.dart';
import 'package:uuid/uuid.dart';

/// Interceptor that ensures every request has an X-Trace-Id header.
///
/// If the request already has one (e.g. from a parent context), it preserves it.
/// Otherwise, it generates a new UUID v4.
class TracingInterceptor extends Interceptor {
  static const String traceIdHeader = 'X-Trace-Id';
  final Uuid _uuid = const Uuid();

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    if (!options.headers.containsKey(traceIdHeader)) {
      options.headers[traceIdHeader] = _uuid.v4();
    }
    super.onRequest(options, handler);
  }
}
