import 'package:equatable/equatable.dart';
import 'package:geolocator/geolocator.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';

class LocationState {
  final ServiceStatus service;
  final LocationPermission permission;
  final LocationAccuracy accuracy;
  final bool isUsable;

  const LocationState({
    required this.service,
    required this.permission,
    required this.accuracy,
    required this.isUsable,
  });
}

class LocationDebugInfo extends Equatable {
  final UserPosition? position;
  final LocationState? state;
  final String? address;
  final Map<String, dynamic>? stats;
  final bool isSending;
  final String? lastSuccessMessage;
  final String? errorMessage;
  final List<UserPosition> workerPositions;

  const LocationDebugInfo({
    this.position,
    this.state,
    this.address,
    this.stats,
    this.isSending = false,
    this.lastSuccessMessage,
    this.errorMessage,
    this.workerPositions = const [],
  });

  LocationDebugInfo copyWith({
    UserPosition? position,
    LocationState? state,
    String? address,
    Map<String, dynamic>? stats,
    bool? isSending,
    String? lastSuccessMessage,
    String? errorMessage,
    bool clearSuccessMessage = false,
    bool clearErrorMessage = false,
    List<UserPosition>? workerPositions,
  }) {
    return LocationDebugInfo(
      position: position ?? this.position,
      state: state ?? this.state,
      address: address ?? this.address,
      stats: stats ?? this.stats,
      isSending: isSending ?? this.isSending,
      lastSuccessMessage: clearSuccessMessage
          ? null
          : (lastSuccessMessage ?? this.lastSuccessMessage),
      errorMessage:
          clearErrorMessage ? null : (errorMessage ?? this.errorMessage),
      workerPositions: workerPositions ?? this.workerPositions,
    );
  }

  @override
  List<Object?> get props => [
        position,
        state,
        address,
        stats,
        isSending,
        lastSuccessMessage,
        errorMessage,
        workerPositions,
      ];
}

