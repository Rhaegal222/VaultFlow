// lib/app/observer/observers/lifecycle_observer.dart

import 'package:flutter/widgets.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_contract.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_bus.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_event.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';

class LifecycleObserver extends WidgetsBindingObserver implements IObserver {
  final ObserverBus _bus;
  bool _running = false;

  LifecycleObserver(this._bus);

  @override
  ObserverId get id => ObserverId.lifecycle;

  @override
  bool get isRunning => _running;

  @override
  Future<void> start() async {
    if (_running) return;
    _running = true;
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  Future<void> stop() async {
    if (!_running) return;
    _running = false;
    WidgetsBinding.instance.removeObserver(this);
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (!_running) return;

    switch (state) {
      case AppLifecycleState.resumed:
        _bus.publish(ObserverEvent(
          sourceId: id,
          trigger: ObserverTrigger.appResumed,
        ));
        final healthCubit = GetIt.I<SystemHealthCubit>();
        healthCubit.checkHealth();
        break;
      case AppLifecycleState.inactive:
        _bus.publish(ObserverEvent(
          sourceId: id,
          trigger: ObserverTrigger.appInactive,
        ));
        break;
      case AppLifecycleState.paused:
        _bus.publish(ObserverEvent(
          sourceId: id,
          trigger: ObserverTrigger.appPaused,
        ));
        break;
      case AppLifecycleState.hidden:
        _bus.publish(ObserverEvent(
          sourceId: id,
          trigger: ObserverTrigger.appHidden,
        ));
        break;
      case AppLifecycleState.detached:
        break;
    }
  }
}

