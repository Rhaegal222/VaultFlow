import 'dart:async';
import 'package:geolocator/geolocator.dart';
import 'package:geocoding/geocoding.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';
import 'package:vaultflow_app/features/debug/domain/entities/location_debug_info.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_local_datasource.dart';

abstract class LocationDebugLocalDataSource {
  Future<UserPosition?> getCurrentPosition();
  Future<LocationState> getLocationState();
  Future<String> getAddressFromCoordinates(double lat, double lng);

  // Tracking
  Future<void> startTracking();
  Future<void> stopTracking();
  Stream<UserPosition> get positionStream; // Aggiunto per esporre lo stream

  Future<List<UserPosition>> getWorkerPositions();
}

class LocationDebugLocalDataSourceImpl implements LocationDebugLocalDataSource {
  final TimestampLocalDataSource timestampLocalDataSource;
  final LocationRepository locationRepository;

  // StreamController broadcast per permettere ascoltatori multipli (UI, log, etc.)
  final _positionController = StreamController<UserPosition>.broadcast();
  StreamSubscription? _locationSubscription;

  LocationDebugLocalDataSourceImpl({
    required this.timestampLocalDataSource,
    required this.locationRepository,
  });

  @override
  Stream<UserPosition> get positionStream => _positionController.stream;

  @override
  Future<UserPosition?> getCurrentPosition() async {
    final result = await locationRepository.getCurrentPosition();
    return result.fold(
      (failure) => null,
      (userPosition) => userPosition,
    );
  }

  @override
  Future<LocationState> getLocationState() async {
    final enabledResult = await locationRepository.isLocationEnabled();
    // Nota: hasPermission ritorna un bool (true se whileInUse o always),
    // non l'enum preciso. Lo mappiamo per il debug state.
    final permissionResult = await locationRepository.checkPermission();

    final isEnabled = enabledResult.getOrElse(() => false);
    final hasPermission = permissionResult.getOrElse(() => false);

    return LocationState(
      service: isEnabled ? ServiceStatus.enabled : ServiceStatus.disabled,
      permission: hasPermission
          ? LocationPermission.whileInUse // Approssimazione basata sul bool
          : LocationPermission.denied,
      accuracy: LocationAccuracy.high,
      isUsable: isEnabled && hasPermission,
    );
  }

  @override
  Future<String> getAddressFromCoordinates(double lat, double lng) async {
    try {
      final placemarks = await placemarkFromCoordinates(lat, lng);
      if (placemarks.isNotEmpty) {
        final place = placemarks.first;
        final parts = <String>[];

        if (place.street != null && place.street!.isNotEmpty) {
          parts.add(place.street!);
        }
        if (place.locality != null && place.locality!.isNotEmpty) {
          parts.add(place.locality!);
        }
        if (place.administrativeArea != null &&
            place.administrativeArea!.isNotEmpty) {
          parts.add(place.administrativeArea!);
        }

        if (parts.isNotEmpty) {
          return parts.join(', ');
        }
      }
    } catch (e) {
      // PlatformException(IO_ERROR) può capitare se offline o quota superata
    }

    return 'Lat: $lat, Lng: $lng';
  }

  @override
  Future<void> startTracking() async {
    await stopTracking(); // Pulisci eventuali sottoscrizioni precedenti

    _locationSubscription = locationRepository.listenLocationUpdates().listen(
      (result) {
        result.fold(
          (failure) {
            // Qui potresti emettere un errore sullo stream se necessario
            // _positionController.addError(failure);
          },
          (userPosition) {
            if (!_positionController.isClosed) {
              _positionController.add(userPosition);
            }
          },
        );
      },
    );
  }

  @override
  Future<void> stopTracking() async {
    await _locationSubscription?.cancel();
    _locationSubscription = null;
  }

  @override
  Future<List<UserPosition>> getWorkerPositions() async {
    try {
      final positions = await timestampLocalDataSource.getRecentPositions();
      return positions.map((p) {
        // Mappatura sicura verso l'oggetto Position di Geolocator
        // Assumiamo che 'p' sia un modello database o simile
        return UserPosition(
          latitude: p.latitude,
          longitude: p.longitude,
          timestamp: p.timestamp,
          accuracy: p.accuracy ?? 0.0,
          altitude: p.altitude ?? 0.0,
          heading: p.heading ?? 0.0,
          speed: p.speed ?? 0.0,
          speedAccuracy: p.speedAccuracy ?? 0.0,
          altitudeAccuracy: p.altitudeAccuracy ?? 0.0,
          headingAccuracy: p.headingAccuracy ?? 0.0,
          isMocked: p.isMocked,
        );
      }).toList();
    } catch (e) {
      return [];
    }
  }

  /// Metodo opzionale per chiudere lo stream controller quando il datasource viene distrutto
  void dispose() {
    _locationSubscription?.cancel();
    _positionController.close();
  }
}

