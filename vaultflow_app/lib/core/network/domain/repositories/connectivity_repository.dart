// lib/core/network/domain/repositories/connectivity_repository.dart

import 'package:vaultflow_app/core/network/domain/entities/connectivity_status.dart';

/// Repository for network connectivity operations
abstract class ConnectivityRepository {
  /// Get current connectivity status
  Future<ConnectivityStatus> getCurrentStatus();

  /// Check if device has network connectivity
  Future<bool> hasConnectivity();

  /// Stream of connectivity status changes
  Stream<ConnectivityStatus> get statusStream;

  /// Start monitoring connectivity changes
  Future<void> startMonitoring();

  /// Stop monitoring connectivity changes
  Future<void> stopMonitoring();
}

