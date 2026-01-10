// lib/features/system_health/data/repositories/system_health_repository_impl.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/system_health/data/datasources/system_check_datasource.dart';
import 'package:vaultflow_app/features/system_health/data/services/check_policy_service.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_check_result.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_health_status.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';
import 'package:vaultflow_app/features/system_health/domain/repositories/system_health_repository.dart';

/// Implementation of SystemHealthRepository
class SystemHealthRepositoryImpl implements SystemHealthRepository {
  final SystemCheckDataSource dataSource;
  final CheckPolicyService policyService;

  const SystemHealthRepositoryImpl({
    required this.dataSource,
    required this.policyService,
  });

  /// Map of check IDs to their policies
  final Map<CheckId, CheckPolicy> _checkPolicies = const {
    CheckId.connectivity: AlwaysCheckPolicy(),
    CheckId.serverReachability: AlwaysCheckPolicy(),
    CheckId.timeSync: AlwaysCheckPolicy(),
    CheckId.location: AuthenticatedCheckPolicy(),
    CheckId.locationPermission: AuthenticatedCheckPolicy(),
  };

  @override
  Future<Either<Failure, SystemHealthStatus>> checkSystemHealth({
    bool ignoreNetworkCalls = false,
  }) async {
    try {
      final results = <CheckId, SystemCheckResult>{};

      // Run checks in priority order
      final checksInOrder = [
        CheckId.connectivity,
        CheckId.serverReachability,
        CheckId.timeSync,
        CheckId
            .location, // This internally checks both services AND permissions
      ];

      bool serverReachable = true;

      for (final checkId in checksInOrder) {
        // Manual offline mode: Skip network related checks
        if (ignoreNetworkCalls &&
            (checkId == CheckId.connectivity ||
                checkId == CheckId.serverReachability ||
                checkId == CheckId.timeSync)) {
          results[checkId] = SystemCheckResult.skipped(
            checkId,
            'Manual offline mode',
          );
          continue;
        }

        // Short-circuit: If connectivity failed, skip everything else
        if (results.containsKey(CheckId.connectivity) &&
            results[CheckId.connectivity]!.isFailure) {
          results[checkId] = SystemCheckResult.skipped(
            checkId,
            'Skipped due to connectivity failure',
          );
          continue;
        }

        // Short-circuit: If server is unreachable, skip TimeSync
        if (checkId == CheckId.timeSync && !serverReachable) {
          results[checkId] = SystemCheckResult.skipped(
            checkId,
            'Skipped due to server unreachability',
          );
          continue;
        }

        final policy = _checkPolicies[checkId] ?? const AlwaysCheckPolicy();

        if (!policyService.shouldRunCheck(policy: policy)) {
          results[checkId] = SystemCheckResult.skipped(
            checkId,
            'Policy not satisfied: ${policy.description}',
          );
          continue;
        }

        final result = await _runCheck(checkId);

        // Update flags based on results
        if (checkId == CheckId.serverReachability && result.isFailure) {
          serverReachable = false;
        }

        // Store result with its actual checkId
        results[result.checkId] = result;
      }

      final status = SystemHealthStatus(
        results: results,
        timestamp: DateTime.now(),
      );

      return Right(status);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, SystemCheckResult>> runSingleCheck(
    CheckId checkId,
  ) async {
    try {
      final policy = _checkPolicies[checkId] ?? const AlwaysCheckPolicy();

      if (!policyService.shouldRunCheck(policy: policy)) {
        final result = SystemCheckResult.skipped(
          checkId,
          'Policy not satisfied: ${policy.description}',
        );
        return Right(result);
      }

      final result = await _runCheck(checkId);
      return Right(result);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  Future<SystemCheckResult> _runCheck(CheckId checkId) async {
    switch (checkId) {
      case CheckId.connectivity:
        return await dataSource.checkConnectivity();
      case CheckId.serverReachability:
        return await dataSource.checkServerReachability();
      case CheckId.timeSync:
        return await dataSource.checkTimeSync();
      case CheckId.location:
        return await dataSource.checkLocation();
      case CheckId.locationPermission:
        // Location permission is checked as part of checkLocation()
        // This case shouldn't be called directly in normal flow
        return await dataSource.checkLocation();
    }
  }
}

