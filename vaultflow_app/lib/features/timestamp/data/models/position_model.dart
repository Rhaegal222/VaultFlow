import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';

class PositionModel extends UserPosition {
  const PositionModel({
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
    required super.isMocked,
  });

  /// Crea un PositionModel partendo dall'entità di dominio
  factory PositionModel.fromEntity(UserPosition position) {
    return PositionModel(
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
      isMocked: position.isMocked,
    );
  }

  /// Crea un PositionModel da JSON (risposta server)
  factory PositionModel.fromJson(Map<String, dynamic> json) {
    return PositionModel(
      latitude: (json['latitude'] as num).toDouble(),
      longitude: (json['longitude'] as num).toDouble(),
      timestamp: DateTime.parse(json['timestamp'] as String),
      accuracy: (json['accuracy'] as num?)?.toDouble() ?? 0.0,
      altitude: (json['altitude'] as num?)?.toDouble() ?? 0.0,
      altitudeAccuracy: (json['altitude_accuracy'] as num?)?.toDouble() ?? 0.0,
      heading: (json['heading'] as num?)?.toDouble() ?? 0.0,
      headingAccuracy: (json['heading_accuracy'] as num?)?.toDouble() ?? 0.0,
      speed: (json['speed'] as num?)?.toDouble() ?? 0.0,
      speedAccuracy: (json['speed_accuracy'] as num?)?.toDouble() ?? 0.0,
      isMocked: json['is_mocked'] as bool? ?? false,
    );
  }

  /// Converte in JSON per l'invio al server
  Map<String, dynamic> toJson() {
    return {
      'latitude': latitude,
      'longitude': longitude,
      'timestamp': timestamp.toIso8601String(),
      'accuracy': accuracy,
      'altitude': altitude,
      'altitude_accuracy': altitudeAccuracy,
      'heading': heading,
      'heading_accuracy': headingAccuracy,
      'speed': speed,
      'speed_accuracy': speedAccuracy,
      'is_mocked': isMocked,
    };
  }
}

