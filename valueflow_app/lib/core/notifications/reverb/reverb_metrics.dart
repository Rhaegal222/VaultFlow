class ReverbMetrics {
  int _eventsReceived = 0;
  int _reconnects = 0;
  DateTime? _lastConnected;

  void incrementEvents() {
    _eventsReceived++;
  }

  void incrementReconnects() {
    _reconnects++;
  }

  void setConnected() {
    _lastConnected = DateTime.now();
  }

  Map<String, dynamic> getMetrics() {
    return {
      'events_received': _eventsReceived,
      'reconnects': _reconnects,
      'uptime_seconds': _lastConnected != null
          ? DateTime.now().difference(_lastConnected!).inSeconds
          : 0,
    };
  }
}
