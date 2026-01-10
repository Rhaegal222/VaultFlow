import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';

abstract class ErrorRepository {
  Future<Either<Failure, void>> retrySystemChecks();
  Future<Either<Failure, void>> openNetworkSettings();
  Future<Either<Failure, void>> openLocationSettings();
  Future<Either<Failure, void>> openDateTimeSettings();
  Future<Either<Failure, void>> requestLocationPermissions();
}
