// lib/app/observer/core/observer_contract.dart

/// Identificatori stabili per gli observer
enum ObserverId {
  connectivity,
  lifecycle,
  timer,
  location,
}

/// Interfaccia minima che ogni observer deve rispettare
abstract class IObserver {
  ObserverId get id;
  bool get isRunning;
  Future<void> start();
  Future<void> stop();
}
