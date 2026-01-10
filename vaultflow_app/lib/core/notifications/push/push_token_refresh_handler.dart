import 'dart:async';
import 'package:vaultflow_app/core/notifications/ports/push_token_port.dart';
import 'package:vaultflow_app/core/notifications/push/register_push_token_usecase.dart';

class PushTokenRefreshHandler {
  final PushTokenPort _tokenPort;
  final RegisterPushTokenUseCase _registerUseCase;
  StreamSubscription<String>? _subscription;

  PushTokenRefreshHandler(this._tokenPort, this._registerUseCase);

  void initialize() {
    _subscription = _tokenPort.onTokenRefresh.listen((newToken) {
      _registerUseCase();
    });
  }

  void dispose() {
    _subscription?.cancel();
  }
}

