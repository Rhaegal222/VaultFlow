import 'dart:async';
import 'package:flutter/widgets.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/logging_config.dart';

/// Buffers log entries and flushes them in batches for performance
class LogBuffer {
  final Future<void> Function(List<LogEntry>) onFlush;

  Timer? _timer;
  final List<LogEntry> _queue = [];
  bool _isDisposed = false;

  LogBuffer({required this.onFlush}) {
    _startTimer();
    _setupAppLifecycleListener();
  }

  /// Add a log entry to the buffer
  void add(LogEntry entry) {
    if (_isDisposed) return;

    _queue.add(entry);

    // Flush if buffer is full
    if (_queue.length >= LoggingConfig.bufferSize) {
      flush();
    }
  }

  /// Manually flush the buffer
  Future<void> flush() async {
    if (_queue.isEmpty || _isDisposed) return;

    final logsToFlush = List<LogEntry>.from(_queue);
    _queue.clear();

    try {
      await onFlush(logsToFlush);
    } catch (e) {
      debugPrint('LogBuffer: Failed to flush logs: $e');
    }
  }

  /// Start the periodic flush timer
  void _startTimer() {
    _timer?.cancel();
    _timer = Timer.periodic(LoggingConfig.flushInterval, (_) {
      flush();
    });
  }

  /// Listen to app lifecycle to flush on background
  void _setupAppLifecycleListener() {
    WidgetsBinding.instance.addObserver(_AppLifecycleObserver(
      onBackground: flush,
    ));
  }

  /// Dispose the buffer
  void dispose() {
    _isDisposed = true;
    _timer?.cancel();
    flush(); // Final flush
  }
}

class _AppLifecycleObserver extends WidgetsBindingObserver {
  final VoidCallback onBackground;

  _AppLifecycleObserver({required this.onBackground});

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused ||
        state == AppLifecycleState.detached) {
      onBackground();
    }
  }
}

