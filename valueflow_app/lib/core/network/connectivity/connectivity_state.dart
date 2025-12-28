// lib/core/adapters/connectivity/connectivity_state.dart

import 'package:connectivity_plus/connectivity_plus.dart';
import 'connectivity_types.dart';

/// Stato di connettività normalizzato
class ConnectivityState {
  final ConnectivityType type;
  final bool hasNetwork;
  final List<ConnectivityResult> raw;

  const ConnectivityState({
    required this.type,
    required this.hasNetwork,
    required this.raw,
  });

  @override
  String toString() =>
      'ConnectivityState(type: $type, hasNetwork: $hasNetwork, raw: $raw)';
}
