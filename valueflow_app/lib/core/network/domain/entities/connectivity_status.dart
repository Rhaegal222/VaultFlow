// lib/core/network/domain/entities/connectivity_status.dart

import 'package:equatable/equatable.dart';
import 'package:vaultflow/core/network/connectivity/connectivity_types.dart';

/// Entity representing network connectivity status
class ConnectivityStatus extends Equatable {
  final ConnectivityType type;
  final bool hasNetwork;
  final DateTime timestamp;

  const ConnectivityStatus({
    required this.type,
    required this.hasNetwork,
    required this.timestamp,
  });

  factory ConnectivityStatus.disconnected() {
    return ConnectivityStatus(
      type: ConnectivityType.none,
      hasNetwork: false,
      timestamp: DateTime.now(),
    );
  }

  factory ConnectivityStatus.connected(ConnectivityType type) {
    return ConnectivityStatus(
      type: type,
      hasNetwork: true,
      timestamp: DateTime.now(),
    );
  }

  @override
  List<Object?> get props => [type, hasNetwork, timestamp];
}
