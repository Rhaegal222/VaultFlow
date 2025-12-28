import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/core/infrastructure/domain/services/system_settings_service.dart';
import 'package:vaultflow/features/error/domain/repositories/error_repository.dart';

import 'package:vaultflow/features/system_health/presentation/cubit/system_health_cubit.dart';

class ErrorRepositoryImpl implements ErrorRepository {
  final SystemHealthCubit systemHealthCubit;
  final SystemSettingsService systemSettingsService;

  ErrorRepositoryImpl({
    required this.systemHealthCubit,
    required this.systemSettingsService,
  });

  @override
  Future<Either<Failure, void>> retrySystemChecks() async {
    try {
      await systemHealthCubit.checkHealth();
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> openNetworkSettings() async {
    try {
      return await systemSettingsService.openNetworkSettings();
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> openLocationSettings() async {
    try {
      return await systemSettingsService.openLocationSettings();
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> openDateTimeSettings() async {
    try {
      return await systemSettingsService.openDateTimeSettings();
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }
}
