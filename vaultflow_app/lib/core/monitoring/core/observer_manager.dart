// lib/app/observer/core/observer_manager.dart

import 'package:vaultflow_app/core/monitoring/core/event_bridge.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_bus.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_contract.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_registry.dart';

class ObserverManager {
  final ObserverBus bus;
  final EventBridge? _bridge;
  final List<IObserver> _observers = [];

  ObserverManager(this.bus, {EventBridge? bridge}) : _bridge = bridge;

  Future<void> start() async {
    if (_observers.isEmpty) {
      _observers.addAll(ObserverRegistry.factories.map((f) => f(bus)));
    }

    for (final obs in _observers) {
      if (!obs.isRunning) {
        await obs.start();
      }
    }
  }

  Future<void> stop() async {
    for (final obs in _observers.reversed) {
      if (obs.isRunning) {
        await obs.stop();
      }
    }

    await _bridge?.dispose();
  }

  Future<void> dispose() async {
    await stop();
  }

  List<IObserver> get observers => List.unmodifiable(_observers);

  bool get anyRunning => _observers.any((o) => o.isRunning);
}

