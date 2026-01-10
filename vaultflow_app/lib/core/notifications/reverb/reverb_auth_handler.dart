import 'package:vaultflow_app/core/notifications/reverb/reverb_client.dart';

class ReverbAuthHandler {
  final ReverbClient _client;

  ReverbAuthHandler(this._client);

  Future<void> handleAuthFailure() async {
    // If Jitter reports an auth error (e.g. 401/403 on private channel subscription),
    // we should try to refresh the token and reconnect.

    // 1. Force token refresh (depends on AuthRepository)
    // await authRepository.refreshToken();

    // 2. Reconnect client (which will fetch new token via provider)
    _client.disconnect();
    await _client.initialize(); // This will get new token
    _client.connect();
  }
}

