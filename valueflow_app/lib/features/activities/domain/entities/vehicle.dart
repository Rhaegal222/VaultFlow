import 'package:equatable/equatable.dart';

class Vehicle extends Equatable {
  final int id;
  final String? plate;
  final String? description;
  final int? vehicleNumber;

  const Vehicle({
    required this.id,
    this.plate,
    this.description,
    this.vehicleNumber,
  });

  @override
  List<Object?> get props => [id, plate, description, vehicleNumber];
}
