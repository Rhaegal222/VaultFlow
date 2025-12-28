// lib/app/observer/core/observer_event.dart

import 'observer_contract.dart';

/// Trigger unificati emessi dagli observer
enum ObserverTrigger {
  connectivityChanged,
  appResumed,
  appInactive,
  appPaused,
  appHidden,
  tick,
  locationStateChanged,
}

/// Evento pubblicato sul bus degli observer
class ObserverEvent {
  final ObserverId sourceId;
  final ObserverTrigger trigger;
  final DateTime timestamp;
  final Map<String, dynamic> data;

  ObserverEvent({
    required this.sourceId,
    required this.trigger,
    DateTime? timestamp,
    Map<String, dynamic>? data,
  })  : timestamp = timestamp ?? DateTime.now(),
        data = data ?? const {};

  @override
  String toString() =>
      'ObserverEvent(source: ${sourceId.name}, trigger: ${trigger.name}, ts: $timestamp)';
}
