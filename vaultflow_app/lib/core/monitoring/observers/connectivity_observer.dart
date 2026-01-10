// lib/app/observer/observers/connectivity_observer.dart

import 'dart:async';
import 'package:vaultflow_app/core/network/connectivity/connectivity.dart';
import '../core/observer_contract.dart';
import '../core/observer_bus.dart';
import '../core/observer_event.dart';

class ConnectivityObserver implements IObserver {
  final ObserverBus _bus;
  final ConnectivityAdapter _adapter = ConnectivityAdapter();

  bool _running = false;
  StreamSubscription<ConnectivityState>? _sub;

  ConnectivityObserver(this._bus);

  @override
  ObserverId get id => ObserverId.connectivity;

  @override
  bool get isRunning => _running;

  @override
  Future<void> start() async {
    if (_running) return;
    _running = true;

    await _adapter.start();

    _sub = _adapter.stream.listen((state) {
      _bus.publish(ObserverEvent(
        sourceId: id,
        trigger: ObserverTrigger.connectivityChanged,
        data: {
          'type': state.type.name,
          'hasNetwork': state.hasNetwork,
        },
      ));
    });
  }

  @override
  Future<void> stop() async {
    if (!_running) return;
    _running = false;
    await _sub?.cancel();
    _sub = null;
    await _adapter.stop();
  }
}

