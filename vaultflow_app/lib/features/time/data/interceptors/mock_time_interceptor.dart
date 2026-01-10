import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';

class MockTimeInterceptor extends Interceptor {
  final SharedPreferences prefs;
  static const String _prefKeyOffset = 'time_mock_offset_seconds';

  MockTimeInterceptor(this.prefs);

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    final seconds = prefs.getInt(_prefKeyOffset) ?? 0;
    if (seconds != 0) {
      final offset = Duration(seconds: seconds);
      // Use standard DateTime.now() because we want the real time + offset
      final mockedTime = DateTime.now().add(offset);
      options.headers['X-Mock-Time'] = mockedTime.toIso8601String();
    }
    super.onRequest(options, handler);
  }
}
