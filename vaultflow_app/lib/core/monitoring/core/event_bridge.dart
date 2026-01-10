// lib/app/observer/core/event_bridge.dart

import 'dart:async';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

import 'observer_bus.dart';
import 'observer_event.dart';
import 'observer_contract.dart';
import 'observer_config.dart';

class SystemCheckSummary {
  final bool hasCriticalIssues;
  final String? firstCriticalIssue;

  const SystemCheckSummary({
    required this.hasCriticalIssues,
    required this.firstCriticalIssue,
  });
}

class _Debouncer {
  final Duration delay;
  Timer? _t;

  _Debouncer(this.delay);

  void call(void Function() action) {
    _t?.cancel();
    _t = Timer(delay, action);
  }

  void flush() {
    _t?.cancel();
    _t = null;
  }

  void dispose() {
    flush();
  }
}

class EventBridge {
  final ObserverBus _bus;
  final Future<SystemCheckSummary> Function() _checkFn;
  final void Function(String? issueCode) _setIssue;
  final LogMessageUseCase _logger;

  StreamSubscription<ObserverEvent>? _sub;

  final _Debouncer _debounceConnectivity = _Debouncer(
      const Duration(milliseconds: ObserverConfig.debounceConnectivityMs));

  final _Debouncer _debounceLifecycle = _Debouncer(
      const Duration(milliseconds: ObserverConfig.debounceLifecycleMs));

  final _Debouncer _debounceLocation = _Debouncer(
      const Duration(milliseconds: ObserverConfig.debounceLocationMs));

  String? _lastIssue;

  EventBridge(
    this._bus, {
    required Future<SystemCheckSummary> Function() checkFn,
    required void Function(String? issueCode) setIssue,
    LogMessageUseCase? logger,
  })  : _checkFn = checkFn,
        _setIssue = setIssue,
        _logger = logger ?? GetIt.I<LogMessageUseCase>();

  Future<void> start() async {
    if (_sub != null) return;

    _sub = _bus.stream.listen((e) {
      switch (e.trigger) {
        case ObserverTrigger.connectivityChanged:
          _debounceConnectivity(_runChecks);
        case ObserverTrigger.appResumed:
        case ObserverTrigger.appInactive:
        case ObserverTrigger.appPaused:
        case ObserverTrigger.appHidden:
          _debounceLifecycle(_runChecks);
        case ObserverTrigger.locationStateChanged:
          _debounceLocation(_runChecks);
        case ObserverTrigger.tick:
          _runChecks();
      }
    });
  }

  Future<void> stop() async {
    await _sub?.cancel();
    _sub = null;

    _debounceConnectivity.flush();
    _debounceLifecycle.flush();
    _debounceLocation.flush();
  }

  Future<void> dispose() async {
    await stop();
    _debounceConnectivity.dispose();
    _debounceLifecycle.dispose();
    _debounceLocation.dispose();
  }

  Future<void> _runChecks() async {
    try {
      final r = await _checkFn();

      if (r.firstCriticalIssue != _lastIssue) {
        _lastIssue = r.firstCriticalIssue;
        _setIssue(r.firstCriticalIssue);
      }
    } catch (e, s) {
      _logger.error(
        'Controllo fallito [Observer ${ObserverId.timer.toString().toUpperCase()}]',
        error: e,
        stackTrace: s,
      );
    }
  }
}

