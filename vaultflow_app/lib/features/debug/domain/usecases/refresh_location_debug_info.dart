import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/location_debug_repository.dart';

class RefreshLocationDebugInfo {
  final LocationDebugRepository repository;

  RefreshLocationDebugInfo(this.repository);

  Future<Either<Failure, void>> call() {
    return repository.refresh();
  }
}

