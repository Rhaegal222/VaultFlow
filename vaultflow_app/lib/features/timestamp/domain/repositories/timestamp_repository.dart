import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/validate_timestamp_start.dart';

abstract class TimestampRepository {
  // Timestamp operations
  Future<Either<Failure, TimestampState>> getState(
      {bool forceOffline = false, bool forceRefresh = false});
  Future<Either<Failure, TimestampState>> startTimestamp({
    UserPosition? position,
    bool forceOffline = false,
  });
  Future<Either<Failure, TimestampState>> stopTimestamp({
    UserPosition? position,
    String? justification,
    bool forceOffline = false,
  });

  // Justification operations
  Future<Either<Failure, void>> saveJustification(String reason);

  // Position tracking
  Future<Either<Failure, void>> savePosition({required UserPosition position});

  // Validation
  Future<Either<Failure, ValidationResult>> validateTimestampStart();

  // Sync operations
  Future<Either<Failure, int>> syncPendingTimestamps();

  // Offline status
  Future<Either<Failure, OfflineStatus>> getOfflineStatus();
}

/// Status of offline operations
class OfflineStatus {
  final int pendingTimestamps;
  final int pendingPositions;
  final int pendingJustifications;
  final bool hasPendingOperations;
  final DateTime? lastSyncAt;

  const OfflineStatus({
    required this.pendingTimestamps,
    required this.pendingPositions,
    required this.pendingJustifications,
    required this.hasPendingOperations,
    this.lastSyncAt,
  });

  factory OfflineStatus.empty() {
    return const OfflineStatus(
      pendingTimestamps: 0,
      pendingPositions: 0,
      pendingJustifications: 0,
      hasPendingOperations: false,
    );
  }
}

