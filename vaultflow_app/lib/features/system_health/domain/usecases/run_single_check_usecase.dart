// lib/features/system_health/domain/usecases/run_single_check_usecase.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_check_result.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';
import 'package:vaultflow_app/features/system_health/domain/repositories/system_health_repository.dart';

/// UseCase for running a single system check
class RunSingleCheckUseCase {
  final SystemHealthRepository repository;

  const RunSingleCheckUseCase(this.repository);

  Future<Either<Failure, SystemCheckResult>> call(CheckId checkId) {
    return repository.runSingleCheck(checkId);
  }
}

