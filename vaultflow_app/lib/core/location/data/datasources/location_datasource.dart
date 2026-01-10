import 'dart:io';
import 'package:geolocator/geolocator.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/location/data/models/user_position_model.dart';
import 'package:vaultflow_app/core/location/domain/entities/location_params.dart'
    as domain;

abstract class LocationDataSource {
  Future<UserPositionModel> getCurrentPosition({domain.LocationParams? params});

  Stream<UserPositionModel> listenLocationUpdates(
      {domain.LocationParams? params});

  Future<LocationPermission> checkPermission();
  Future<LocationPermission> requestPermission();
  Future<bool> isLocationEnabled();
  Future<bool> openAppSettings();
  Future<bool> openLocationSettings();
}

class LocationDataSourceImpl implements LocationDataSource {
  @override
  Future<UserPositionModel> getCurrentPosition(
      {domain.LocationParams? params}) async {
    try {
      final settings = _getSettings(params);

      final position = await Geolocator.getCurrentPosition(
        locationSettings: settings,
      );

      return UserPositionModel.fromGeolocator(position);
    } catch (e) {
      throw _handleException(e);
    }
  }

  @override
  Stream<UserPositionModel> listenLocationUpdates(
      {domain.LocationParams? params}) {
    final settings = _getSettings(params);
    return Geolocator.getPositionStream(locationSettings: settings).map(
      (position) => UserPositionModel.fromGeolocator(position),
    );
  }

  @override
  Future<LocationPermission> checkPermission() async =>
      await Geolocator.checkPermission();

  @override
  Future<LocationPermission> requestPermission() async =>
      await Geolocator.requestPermission();

  @override
  Future<bool> isLocationEnabled() async =>
      await Geolocator.isLocationServiceEnabled();

  @override
  Future<bool> openAppSettings() async => await Geolocator.openAppSettings();

  @override
  Future<bool> openLocationSettings() async =>
      await Geolocator.openLocationSettings();

  // --- PRIVATE HELPERS ---

  LocationSettings _getSettings(domain.LocationParams? params) {
    final p = params ?? const domain.LocationParams();

    LocationAccuracy accuracy;

    switch (p.accuracy) {
      case domain.LocationAccuracy.low:
        accuracy = LocationAccuracy.low;
        break;
      case domain.LocationAccuracy.balanced:
        accuracy = LocationAccuracy.medium;
        break;
      case domain.LocationAccuracy.high:
        accuracy = LocationAccuracy.high;
        break;
      case domain.LocationAccuracy.best:
        accuracy = LocationAccuracy.best;
        break;
    }

    if (Platform.isAndroid) {
      return AndroidSettings(
        accuracy: accuracy,
        distanceFilter: p.distanceFilter,
        forceLocationManager: true,
        intervalDuration: const Duration(seconds: 5),
        timeLimit: p.timeLimit,
      );
    } else if (Platform.isIOS || Platform.isMacOS) {
      return AppleSettings(
        accuracy: accuracy,
        activityType: ActivityType.fitness,
        distanceFilter: p.distanceFilter,
        pauseLocationUpdatesAutomatically: false,
        showBackgroundLocationIndicator: true,
        timeLimit: p.timeLimit,
      );
    } else {
      return LocationSettings(
        accuracy: accuracy,
        distanceFilter: p.distanceFilter,
        timeLimit: p.timeLimit,
      );
    }
  }

  Exception _handleException(dynamic e) {
    return CacheException(e.toString());
  }
}

