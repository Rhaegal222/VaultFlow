import 'package:geolocator/geolocator.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';

class UserPositionModel extends UserPosition {
  const UserPositionModel({
    required super.latitude,
    required super.longitude,
    required super.timestamp,
    required super.accuracy,
    required super.altitude,
    required super.altitudeAccuracy,
    required super.heading,
    required super.headingAccuracy,
    required super.speed,
    required super.speedAccuracy,
    super.floor,
    required super.isMocked,
  });

  factory UserPositionModel.fromGeolocator(Position position) {
    return UserPositionModel(
      latitude: position.latitude,
      longitude: position.longitude,
      timestamp: position.timestamp,
      accuracy: position.accuracy,
      altitude: position.altitude,
      altitudeAccuracy: position.altitudeAccuracy,
      heading: position.heading,
      headingAccuracy: position.headingAccuracy,
      speed: position.speed,
      speedAccuracy: position.speedAccuracy,
      floor: position.floor,
      isMocked: position.isMocked,
    );
  }
}

