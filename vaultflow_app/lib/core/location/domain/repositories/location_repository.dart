import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/location_params.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';

abstract class LocationRepository {
  Future<Either<Failure, UserPosition>> getCurrentPosition(
      {LocationParams? params});
  Stream<Either<Failure, UserPosition>> listenLocationUpdates(
      {LocationParams? params});
  Future<Either<Failure, bool>> checkPermission();
  Future<Either<Failure, bool>> requestPermission();
  Future<Either<Failure, bool>> isLocationEnabled();
  Future<Either<Failure, bool>> openSettings();
}

