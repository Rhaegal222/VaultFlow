import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';

/// Use case to synchronize pending timestamp operations with the server.
///
/// This will attempt to sync all offline operations (timestamps, positions, justifications)
/// that are marked as pending in the local database.
///
/// Returns the number of successfully synced operations.
class SyncPendingTimestamps {
  final TimestampRepository repository;

  SyncPendingTimestamps(this.repository);

  /// Syncs all pending operations and returns count of synced items
  Future<Either<Failure, int>> call() async {
    return await repository.syncPendingTimestamps();
  }
}

