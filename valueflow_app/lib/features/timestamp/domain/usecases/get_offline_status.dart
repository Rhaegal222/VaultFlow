import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/features/timestamp/domain/repositories/timestamp_repository.dart';

/// Use case to get the current offline status.
///
/// Returns information about pending operations that haven't been synced to the server yet.
/// This is useful for showing sync indicators in the UI.
class GetOfflineStatus {
  final TimestampRepository repository;

  GetOfflineStatus(this.repository);

  /// Gets the current offline/sync status
  Future<Either<Failure, OfflineStatus>> call() async {
    return await repository.getOfflineStatus();
  }
}
