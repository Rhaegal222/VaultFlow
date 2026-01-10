import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/system_settings_service.dart';
import 'package:vaultflow_app/features/error/domain/repositories/error_repository.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';
import 'package:geolocator/geolocator.dart';

import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';

class ErrorRepositoryImpl implements ErrorRepository {
  final SystemHealthCubit systemHealthCubit;
  final SystemSettingsService systemSettingsService;
  final LocationRepository locationRepository;

  ErrorRepositoryImpl({
    required this.systemHealthCubit,
    required this.systemSettingsService,
    required this.locationRepository,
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

  @override
  Future<Either<Failure, void>> requestLocationPermissions() async {
    try {
      final result = await locationRepository.requestPermission();
      return result.fold(
        (failure) => Left(failure),
        (permission) async {
          // If permission is not "Always" or "WhileInUse", open app settings to let user change it
          if (permission != LocationPermission.always &&
              permission != LocationPermission.whileInUse) {
            return await systemSettingsService.openAppSettings();
          }
          return const Right(null);
        },
      );
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }
}

