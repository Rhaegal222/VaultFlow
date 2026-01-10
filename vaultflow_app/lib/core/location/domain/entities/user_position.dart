import 'package:equatable/equatable.dart';

class UserPosition extends Equatable {
  final double latitude;
  final double longitude;
  final DateTime timestamp;
  final double accuracy;
  final double altitude;
  final double altitudeAccuracy;
  final double heading;
  final double headingAccuracy;
  final double speed;
  final double speedAccuracy;
  final int? floor;
  final bool isMocked;

  const UserPosition({
    required this.latitude,
    required this.longitude,
    required this.timestamp,
    required this.accuracy,
    required this.altitude,
    required this.altitudeAccuracy,
    required this.heading,
    required this.headingAccuracy,
    required this.speed,
    required this.speedAccuracy,
    this.floor,
    required this.isMocked,
  });

  factory UserPosition.empty() {
    return UserPosition(
      latitude: 0,
      longitude: 0,
      timestamp: DateTime.now(),
      accuracy: 0,
      altitude: 0,
      altitudeAccuracy: 0,
      heading: 0,
      headingAccuracy: 0,
      speed: 0,
      speedAccuracy: 0,
      floor: null,
      isMocked: false,
    );
  }

  // Aggiungi qui il copyWith se ti serve (consigliato)

  @override
  List<Object?> get props => [
        latitude,
        longitude,
        timestamp,
        accuracy,
        altitude,
        altitudeAccuracy,
        heading,
        headingAccuracy,
        speed,
        speedAccuracy,
        floor,
        isMocked,
      ];
}
