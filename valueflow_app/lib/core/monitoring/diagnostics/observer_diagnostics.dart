// lib/app/observer/diagnostics/observer_diagnostics.dart

import 'dart:async';
import '../core/observer_bus.dart';
import '../core/observer_contract.dart';
import '../core/observer_event.dart';

class ObserverStats {
  final int totalEvents;
  final Map<ObserverTrigger, int> triggerCount;
  final Map<ObserverId, int> sourceCount;
  final Map<ObserverId, ObserverEvent> lastEventBySource;
  final List<ObserverEvent> lastEvents;
  final DateTime startedAt;
  final DateTime? lastEventAt;

  const ObserverStats({
    required this.totalEvents,
    required this.triggerCount,
    required this.sourceCount,
    required this.lastEventBySource,
    required this.lastEvents,
    required this.startedAt,
    required this.lastEventAt,
  });

  @override
  String toString() {
    return 'ObserverStats(total=, '
        'triggers=, '
        'sources=, '
        'lastEventAt=, '
        'lastEvents=)';
  }
}

class ObserverDiagnostics {
  final ObserverBus _bus;
  final int capacity;

  StreamSubscription<ObserverEvent>? _sub;

  final DateTime _startedAt = DateTime.now();
  DateTime? _lastEventAt;
  int _total = 0;

  final Map<ObserverTrigger, int> _triggerCount = {
    for (final t in ObserverTrigger.values) t: 0
  };

  final Map<ObserverId, int> _sourceCount = {
    for (final s in ObserverId.values) s: 0
  };

  final Map<ObserverId, ObserverEvent> _lastEventBySource = {};
  final List<ObserverEvent> _lastEvents = [];

  ObserverDiagnostics(this._bus, {this.capacity = 200})
      : assert(capacity > 0, 'capacity deve essere > 0');

  Future<void> start() async {
    if (_sub != null) return;
    _sub = _bus.stream.listen(_onEvent, onError: _onError);
  }

  Future<void> stop() async {
    await _sub?.cancel();
    _sub = null;
  }

  Future<void> dispose() async {
    await stop();
  }

  void reset() {
    _total = 0;
    _lastEventAt = null;
    for (final t in _triggerCount.keys) {
      _triggerCount[t] = 0;
    }
    for (final s in _sourceCount.keys) {
      _sourceCount[s] = 0;
    }
    _lastEventBySource.clear();
    _lastEvents.clear();
  }

  ObserverStats snapshot() {
    return ObserverStats(
      totalEvents: _total,
      triggerCount: Map.unmodifiable(_triggerCount),
      sourceCount: Map.unmodifiable(_sourceCount),
      lastEventBySource: Map.unmodifiable(_lastEventBySource),
      lastEvents: List.unmodifiable(_lastEvents),
      startedAt: _startedAt,
      lastEventAt: _lastEventAt,
    );
  }

  void _onEvent(ObserverEvent e) {
    _total += 1;
    _lastEventAt = e.timestamp;
    _triggerCount.update(e.trigger, (v) => v + 1, ifAbsent: () => 1);
    _sourceCount.update(e.sourceId, (v) => v + 1, ifAbsent: () => 1);
    _lastEventBySource[e.sourceId] = e;
    _lastEvents.add(e);
    if (_lastEvents.length > capacity) {
      _lastEvents.removeAt(0);
    }
  }

  void _onError(Object err, [StackTrace? st]) {
    // Ignora errori del bus per non interferire
  }
}
