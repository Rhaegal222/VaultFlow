// lib/features/system_health/domain/entities/system_health_status.dart

import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_check_result.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';

/// Overall system health status
class SystemHealthStatus extends Equatable {
  final Map<CheckId, SystemCheckResult> results;
  final DateTime timestamp;

  const SystemHealthStatus({
    required this.results,
    required this.timestamp,
  });

  /// Whether all checks passed
  bool get isHealthy =>
      results.values.every((result) => result.isOk || result.skipped);

  /// List of failed checks
  List<SystemCheckResult> get failedChecks =>
      results.values.where((result) => result.isFailure).toList();

  /// Get the first critical issue code (for routing)
  String? get criticalIssueCode {
    final failed = failedChecks;
    if (failed.isEmpty) return null;

    // Priority order: connectivity > server > time > location services > location permission
    for (final checkId in [
      CheckId.connectivity,
      CheckId.serverReachability,
      CheckId.timeSync,
      CheckId.location,
      CheckId.locationPermission,
    ]) {
      final result = results[checkId];
      if (result != null && result.isFailure) {
        return _mapCheckIdToErrorCode(checkId);
      }
    }
    return null;
  }

  String _mapCheckIdToErrorCode(CheckId checkId) {
    switch (checkId) {
      case CheckId.connectivity:
        return 'no_connection';
      case CheckId.serverReachability:
        return 'server_unreachable';
      case CheckId.timeSync:
        return 'time_sync_error';
      case CheckId.location:
        return 'location_services_off';
      case CheckId.locationPermission:
        return 'location_permission_denied';
    }
  }

  @override
  List<Object?> get props => [results, timestamp];
}

