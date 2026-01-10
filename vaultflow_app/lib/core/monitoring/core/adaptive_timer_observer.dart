// lib/app/observer/core/adaptive_timer_observer.dart

import 'dart:async';
import 'package:vaultflow_app/core/monitoring/core/observer_bus.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_config.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_contract.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_event.dart';

class AdaptiveTimerObserver implements IObserver {
  final ObserverBus _bus;

  @override
  final ObserverId id;

  final Stream<String?>? _issueStream;

  Timer? _timer;
  bool _started = false;
  int _stepIndex = 0;
  int _okStreak = 0;
  String? _lastIssue;
  StreamSubscription<String?>? _issueSub;
  StreamSubscription<ObserverEvent>? _busSub;

  AdaptiveTimerObserver({
    required ObserverBus bus,
    Stream<String?>? issueStream,
    this.id = ObserverId.timer,
  })  : _bus = bus,
        _issueStream = issueStream;

  @override
  bool get isRunning => _started;

  @override
  Future<void> start() async {
    if (_started) return;
    _started = true;

    if (_issueStream != null) {
      // Si iscrive allo stream delle anomalie
      _issueSub = _issueStream.listen((issue) {
        final wasHealthy = _lastIssue == null;
        final isHealthy = issue == null;
        _lastIssue = issue;

        if (isHealthy && !wasHealthy) {
          // Resetta il backoff e "risveglia" il timer schedulando un tick.
          _resetBackoff();
        } else if (!isHealthy && wasHealthy) {
          // Ferma il timer e resetta il backoff (ma non riavvia).
          _pause();
          _resetBackoffStepOnly();
        }
      });
    }

    _busSub = _bus.stream.listen((e) {
      switch (e.trigger) {
        case ObserverTrigger.connectivityChanged:
          _resetBackoff();
        case ObserverTrigger.locationStateChanged:
          _resetBackoff();
        case ObserverTrigger.appResumed:
          _resetBackoff();
        case ObserverTrigger.appInactive:
        case ObserverTrigger.appPaused:
        case ObserverTrigger.appHidden:
          _pause();
        case ObserverTrigger.tick:
          // Ignora i tick stessi
          break;
      }
    });

    _scheduleNextTick();
  }

  @override
  Future<void> stop() async {
    if (!_started) return;
    _started = false;

    _timer?.cancel();
    _timer = null;

    await _issueSub?.cancel();
    _issueSub = null;

    await _busSub?.cancel();
    _busSub = null;

    _okStreak = 0;
  }

  Future<void> dispose() async {
    await stop();
  }

  void _scheduleNextTick() {
    if (_timer != null) {
      _timer!.cancel();
    }
    final ms = _currentIntervalMs();
    _timer = Timer(Duration(milliseconds: ms), _onTick);
  }

  void _onTick() {
    if (!_started) return;

    if (_lastIssue != null) {
      // Resetta il backoff (pronto a ripartire veloce)
      _resetBackoffStepOnly();
      // Ferma il timer e NON schedula il prossimo tick.
      _timer?.cancel();
      _timer = null;
      return;
    }
    _bus.publish(ObserverEvent(
      sourceId: id,
      trigger: ObserverTrigger.tick,
    ));

    _okStreak += 1;
    final needed = ObserverConfig.okTicksPerStep;

    if (_okStreak >= needed &&
        _stepIndex < ObserverConfig.timerBackoffMs.length - 1) {
      _stepIndex += 1;
      _okStreak = 0;
    }

    _scheduleNextTick();
  }

  /// Resetta il backoff e schedula il prossimo tick ("Risveglia").
  void _resetBackoff() {
    _stepIndex = 0;
    _okStreak = 0;

    _scheduleNextTick();
  }

  /// Resetta solo il backoff, *senza* schedulare un tick.
  void _resetBackoffStepOnly() {
    _stepIndex = 0;
    _okStreak = 0;
  }

  /// Ferma il timer ("Stop").
  void _pause() {
    if (_timer != null) {
      _timer!.cancel();
      _timer = null;
    }
  }

  int _currentIntervalMs() => ObserverConfig.timerBackoffMs[
      _stepIndex.clamp(0, ObserverConfig.timerBackoffMs.length - 1)];

  // ignore: unused_element
  int _currentIntervalSeconds() => _currentIntervalMs() ~/ 1000;
}

