import 'dart:io';
import 'package:app_settings/app_settings.dart';
import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/system_settings_service.dart';

/// Implementation of SystemSettingsService using app_settings package
class SystemSettingsServiceImpl implements SystemSettingsService {
  @override
  Future<Either<Failure, void>> openAppSettings() async {
    try {
      await AppSettings.openAppSettings();
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to open app settings: $e'));
    }
  }

  @override
  Future<Either<Failure, void>> openLocationSettings() async {
    try {
      if (Platform.isAndroid) {
        await AppSettings.openAppSettings(type: AppSettingsType.location);
      } else {
        await AppSettings.openAppSettings();
      }
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to open location settings: $e'));
    }
  }

  @override
  Future<Either<Failure, void>> openNetworkSettings() async {
    try {
      if (Platform.isAndroid) {
        await AppSettings.openAppSettings(type: AppSettingsType.wifi);
      } else {
        await AppSettings.openAppSettings();
      }
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to open network settings: $e'));
    }
  }

  @override
  Future<Either<Failure, void>> openDateTimeSettings() async {
    try {
      if (Platform.isAndroid) {
        await AppSettings.openAppSettings(type: AppSettingsType.date);
      } else {
        await AppSettings.openAppSettings();
      }
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to open date settings: $e'));
    }
  }
}

