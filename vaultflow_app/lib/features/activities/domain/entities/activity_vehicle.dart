import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/vehicle.dart';

class ActivityVehicle extends Equatable {
  final int id;
  final int? activityId;
  final int? vehicleId;
  final Vehicle? vehicle;

  const ActivityVehicle({
    required this.id,
    this.activityId,
    this.vehicleId,
    this.vehicle,
  });

  @override
  List<Object?> get props => [id, activityId, vehicleId, vehicle];
}

