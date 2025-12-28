import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/features/sync/domain/entities/sync_status.dart';

abstract class SyncRepository {
  /// Stream of current sync status
  Stream<SyncStatus> get statusStream;

  /// Triggers a full synchronization with the backend
  Future<Either<Failure, void>> syncData();

  /// Exports current data to a .vaultflow file
  Future<Either<Failure, String>> exportVault(String password);

  /// Imports data from a .vaultflow file
  Future<Either<Failure, void>> importVault(String filePath, String password);

  /// Clears validation/sync metadata
  Future<void> clearSyncData();
}
