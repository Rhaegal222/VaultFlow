import 'dart:async';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/notifications/reverb/reverb_client.dart';

import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class ReverbConnectionManager {
  final ReverbClient _client;
  final Connectivity _connectivity;
  final AuthRepository _authRepository;

  StreamSubscription? _connectivitySubscription;
  StreamSubscription? _authSubscription;
  Timer? _pingTimer;

  ReverbConnectionManager(
    this._client,
    this._connectivity,
    this._authRepository,
  );

  void start() {
    debugPrint('[ReverbConnectionManager] Starting...');
    _startAuthMonitoring();
    _startConnectivityMonitoring();
    _startPing();
  }

  void stop() {
    _authSubscription?.cancel();
    _connectivitySubscription?.cancel();
    _pingTimer?.cancel();
    _client.disconnect();
  }

  Future<void> cleanDisconnect() async {
    debugPrint('[ReverbConnectionManager] Performing clean disconnect...');
    await _client.disconnect();
  }

  void _startAuthMonitoring() {
    _authSubscription = _authRepository.authStateChanges.listen((user) {
      if (user != null) {
        debugPrint(
            '[ReverbConnectionManager] User authenticated: ${user.id}. connecting...');
        _connect();
      } else {
        debugPrint(
            '[ReverbConnectionManager] User unauthenticated. Disconnecting...');
        _client.disconnect();
      }
    });
  }

  void _connect() {
    runZonedGuarded(() {
      _client.initialize().then((_) {
        _client.connect();
        // Feature subscriptions are now handled by their respective feature handlers (e.g., SupportNotificationHandler)
      });
    }, (error, stack) {
      // Suppress known library error regarding close code 1001
      if (!error.toString().contains('Invalid argument')) {
        debugPrint(
            '[ReverbConnectionManager] Async error in connection zone (ignored): $error');
      }
    });
  }

  void _startConnectivityMonitoring() {
    _connectivitySubscription =
        _connectivity.onConnectivityChanged.listen((results) {
      if (results.isNotEmpty && !results.contains(ConnectivityResult.none)) {
        // Reconnect logic if we are authenticated
        if (_authRepository.currentUser != null) {
          debugPrint(
              '[ReverbConnectionManager] Network restored. Reconnecting...');
          _connect();
        }
      }
    });
  }

  void _startPing() {
    // Placeholder
  }
}

