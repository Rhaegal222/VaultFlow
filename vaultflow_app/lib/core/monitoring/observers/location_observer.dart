// lib/app/observer/observers/location_observer.dart

import 'dart:async';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_bus.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_contract.dart';
import 'package:vaultflow_app/core/location/domain/usecases/listen_location_updates_usecase.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_event.dart';

class LocationObserver implements IObserver {
  final ObserverBus _bus;
  final ListenLocationUpdatesUseCase _listenLocationUpdates =
      GetIt.I<ListenLocationUpdatesUseCase>();

  bool _running = false;
  StreamSubscription? _sub;

  LocationObserver(this._bus);

  @override
  ObserverId get id => ObserverId.location;

  @override
  bool get isRunning => _running;

  @override
  Future<void> start() async {
    if (_running) return;
    _running = true;

    final stream = _listenLocationUpdates();
    _sub = stream.listen((result) {
      result.fold(
        (failure) {
          // Handle failure if needed, maybe log it
        },
        (position) {
          _bus.publish(ObserverEvent(
            sourceId: id,
            trigger: ObserverTrigger.locationStateChanged,
            data: {
              'latitude': position.latitude,
              'longitude': position.longitude,
              'accuracy': position.accuracy,
              'timestamp': position.timestamp.toIso8601String(),
            },
          ));
        },
      );
    });
  }

  @override
  Future<void> stop() async {
    if (!_running) return;
    _running = false;
    await _sub?.cancel();
    _sub = null;
  }
}

