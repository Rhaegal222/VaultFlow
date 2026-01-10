// lib/features/system_health/domain/usecases/check_system_health_usecase.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_health_status.dart';
import 'package:vaultflow_app/features/system_health/domain/repositories/system_health_repository.dart';

/// UseCase for checking overall system health
class CheckSystemHealthUseCase {
  final SystemHealthRepository repository;

  const CheckSystemHealthUseCase(this.repository);

  Future<Either<Failure, SystemHealthStatus>> call({
    bool ignoreNetworkCalls = false,
  }) {
    return repository.checkSystemHealth(ignoreNetworkCalls: ignoreNetworkCalls);
  }
}

