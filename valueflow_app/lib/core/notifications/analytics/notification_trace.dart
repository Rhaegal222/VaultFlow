class NotificationTrace {
  final String traceId;
  final DateTime startTime;

  NotificationTrace(this.traceId) : startTime = DateTime.now();

  void startStage(String stage) {
    // print('Trace [$traceId] - Start: $stage at ${DateTime.now()}');
    // PerformanceMonitor.startTrace('notif_$stage');
  }

  void endStage(String stage) {
    // print('Trace [$traceId] - End: $stage at ${DateTime.now()}');
    // PerformanceMonitor.stopTrace('notif_$stage');
  }

  void complete() {
    // final duration = DateTime.now().difference(startTime);
    // print('Trace [$traceId] - Completed in ${duration.inMilliseconds}ms');
  }
}
