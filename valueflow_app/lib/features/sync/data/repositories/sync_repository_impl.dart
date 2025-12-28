import 'dart:async';
import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/features/sync/data/datasources/file_vault_datasource.dart';
import 'package:vaultflow/features/sync/data/datasources/sync_remote_datasource.dart';
import 'package:vaultflow/features/sync/domain/entities/sync_status.dart';
import 'package:vaultflow/features/sync/domain/repositories/sync_repository.dart';
import 'package:vaultflow/app/database/app_database.dart';

class SyncRepositoryImpl implements SyncRepository {
  final SyncRemoteDataSource remoteDataSource;
  final FileVaultDataSource fileVaultDataSource;
  final AppDatabase? db;

  final _statusController = StreamController<SyncStatus>.broadcast();
  SyncStatus _currentStatus = SyncStatus.initial();

  SyncRepositoryImpl({
    required this.remoteDataSource,
    required this.fileVaultDataSource,
    required this.db,
  });

  @override
  Stream<SyncStatus> get statusStream => _statusController.stream;

  void _updateStatus(SyncStatus status) {
    _currentStatus = status;
    _statusController.add(status);
  }

  @override
  Future<Either<Failure, void>> syncData() async {
    _updateStatus(_currentStatus.copyWith(state: SyncState.syncing));
    try {
      // TODO: Implement actual data gathering and merging logic
      // 1. Get local changes
      // 2. Push to remote
      // 3. Pull from remote
      // 4. Apply to DB

      await Future.delayed(const Duration(seconds: 2)); // Mock delay

      _updateStatus(_currentStatus.copyWith(
        state: SyncState.success,
        lastSyncTime: DateTime.now(),
        errorMessage: null,
      ));
      return const Right(null);
    } catch (e) {
      _updateStatus(_currentStatus.copyWith(
        state: SyncState.error,
        errorMessage: e.toString(),
      ));
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, String>> exportVault(String password) async {
    try {
      // TODO: Fetch all data from DB
      final data = <String, dynamic>{
        'version': 1,
        'assets': [],
        'transactions': []
      };
      final path = await fileVaultDataSource.exportVault(data, password);
      return Right(path);
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> importVault(
      String filePath, String password) async {
    try {
      final _ = await fileVaultDataSource.importVault(filePath, password);
      // TODO: Restore data to DB
      return const Right(null);
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }

  @override
  Future<void> clearSyncData() async {
    _updateStatus(SyncStatus.initial());
  }
}
