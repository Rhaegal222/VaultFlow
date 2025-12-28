import '../observers/connectivity_observer.dart';
import '../observers/lifecycle_observer.dart';
import '../observers/location_observer.dart';
import 'observer_bus.dart';
import 'observer_contract.dart';

typedef ObserverFactory = IObserver Function(ObserverBus bus);

class ObserverRegistry {
  static List<ObserverFactory> factories = [
    (bus) => ConnectivityObserver(bus),
    (bus) => LifecycleObserver(bus),
    (bus) => LocationObserver(bus),
  ];
}
