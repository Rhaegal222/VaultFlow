import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/features/garage/domain/entities/vehicle.dart';

/// Repository interface for Vehicle/Garage operations.
/// Following Protocol V3: abstract class, no 'I' prefix, Either return type.
abstract class GarageRepository {
  Future<Either<Failure, List<Vehicle>>> getVehicles();
  Future<Either<Failure, Vehicle>> getVehicleById(String id);
  Future<Either<Failure, Vehicle>> createVehicle(Vehicle vehicle);
  Future<Either<Failure, Vehicle>> updateVehicle(Vehicle vehicle);
  Future<Either<Failure, void>> deleteVehicle(String id);
}
