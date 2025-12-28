// lib/app/observer/core/observer_config.dart

class ObserverConfig {
  static const int debounceConnectivityMs = int.fromEnvironment(
      'OBSERVER_DEBOUNCE_CONNECTIVITY_MS',
      defaultValue: 300);

  static const int debounceLifecycleMs =
      int.fromEnvironment('OBSERVER_DEBOUNCE_LIFECYCLE_MS', defaultValue: 200);

  static const int debounceLocationMs =
      int.fromEnvironment('OBSERVER_DEBOUNCE_LOCATION_MS', defaultValue: 300);

  static const String _backoffCsv = String.fromEnvironment(
    'OBSERVER_TIMER_BACKOFF',
    defaultValue: '10000,20000,30000,40000,60000,90000,120000',
  );

  static const int okTicksPerStep =
      int.fromEnvironment('OBSERVER_OK_TICKS_PER_STEP', defaultValue: 2);

  static List<int> get timerBackoffMs {
    final parts =
        _backoffCsv.split(',').map((s) => s.trim()).where((s) => s.isNotEmpty);
    final parsed = <int>[];
    for (final p in parts) {
      final v = int.tryParse(p);
      if (v != null && v > 0) parsed.add(v);
    }
    return parsed.isNotEmpty
        ? parsed
        : const [10000, 20000, 30000, 40000, 60000, 90000, 120000];
  }

  static int get timerIntervalMs => timerBackoffMs.first;
}
