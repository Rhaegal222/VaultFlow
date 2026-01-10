// lib/features/system_health/domain/repositories/system_health_repository.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_check_result.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_health_status.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';

/// Repository for system health checks
abstract class SystemHealthRepository {
  /// Run all system health checks
  Future<Either<Failure, SystemHealthStatus>> checkSystemHealth({
    bool ignoreNetworkCalls = false,
  });

  /// Run a single specific check
  Future<Either<Failure, SystemCheckResult>> runSingleCheck(CheckId checkId);
}

