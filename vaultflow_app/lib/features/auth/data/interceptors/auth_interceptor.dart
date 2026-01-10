import 'package:dio/dio.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_local_datasource.dart';

class AuthInterceptor extends Interceptor {
  final AuthLocalDataSource localDataSource;

  AuthInterceptor({required this.localDataSource});

  @override
  Future<void> onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Don't overwrite manually set Authorization header (e.g., for 2FA temp token)
    if (options.headers.containsKey('Authorization')) {
      handler.next(options);
      return;
    }

    // Add token from storage if available
    final token = await localDataSource.getToken();
    if (token != null && token.accessToken.isNotEmpty) {
      options.headers['Authorization'] = 'Bearer ${token.accessToken}';
    }
    handler.next(options);
  }
}

