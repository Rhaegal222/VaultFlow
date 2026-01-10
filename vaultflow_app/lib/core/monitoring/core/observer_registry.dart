import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_state.dart';
import '../observers/connectivity_observer.dart';
import '../observers/lifecycle_observer.dart';
import '../observers/location_observer.dart';
import 'adaptive_timer_observer.dart';
import 'observer_bus.dart';
import 'observer_contract.dart';

typedef ObserverFactory = IObserver Function(ObserverBus bus);

class ObserverRegistry {
  static List<ObserverFactory> factories = [
    (bus) => ConnectivityObserver(bus),
    (bus) => LifecycleObserver(bus),
    (bus) {
      final cubit = GetIt.I<SystemHealthCubit>();

      Stream<String?> issueStream() async* {
        // Emit current state first
        if (cubit.state is SystemHealthIssue) {
          yield (cubit.state as SystemHealthIssue).code;
        } else if (cubit.state is SystemHealthError) {
          yield 'generic_error';
        } else {
          yield null;
        }

        // Then emit updates
        yield* cubit.stream.map((state) {
          if (state is SystemHealthIssue) return state.code;
          if (state is SystemHealthError) return 'generic_error';
          return null;
        });
      }

      return AdaptiveTimerObserver(
        bus: bus,
        issueStream: issueStream(),
      );
    },
    (bus) => LocationObserver(bus),
  ];
}

