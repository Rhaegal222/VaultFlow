import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';

/// Service contract for opening system settings
abstract class SystemSettingsService {
  Future<Either<Failure, void>> openAppSettings();
  Future<Either<Failure, void>> openLocationSettings();
  Future<Either<Failure, void>> openNetworkSettings();
  Future<Either<Failure, void>> openDateTimeSettings();
}

