// lib/app/observer/core/observer_bus.dart

import 'dart:async';
import 'observer_event.dart';

/// Bus unificato per la pubblicazione degli ObserverEvent
class ObserverBus {
  final _controller = StreamController<ObserverEvent>.broadcast();

  Stream<ObserverEvent> get stream => _controller.stream;

  void publish(ObserverEvent event) {
    if (_controller.isClosed) return;
    _controller.add(event);
  }

  StreamSubscription<ObserverEvent> listen(
    void Function(ObserverEvent) onData,
  ) {
    return stream.listen(onData);
  }

  Future<void> dispose() async {
    await _controller.close();
  }
}
