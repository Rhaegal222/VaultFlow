// lib/core/monitoring/app_observer.dart

import 'dart:async';

import 'package:flutter/widgets.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/monitoring/core/event_bridge.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_manager.dart';
import 'package:vaultflow_app/core/monitoring/diagnostics/observer_diagnostics.dart';

class AppObserverController {
  const AppObserverController._();

  static Future start() async {
    final manager = GetIt.I<ObserverManager>();
    final bridge = GetIt.I<EventBridge>();
    final diag = GetIt.I<ObserverDiagnostics>();

    await manager.start();
    await bridge.start();
    await diag.start();
  }

  static Future stop() async {
    final manager = GetIt.I<ObserverManager>();
    final bridge = GetIt.I<EventBridge>();
    final diag = GetIt.I<ObserverDiagnostics>();

    await bridge.stop();
    await manager.stop();
    await diag.stop();
  }
}

class ObserverSubsystemBootstrap extends StatefulWidget {
  final Widget child;

  const ObserverSubsystemBootstrap({super.key, required this.child});

  @override
  State<ObserverSubsystemBootstrap> createState() =>
      _ObserverSubsystemBootstrapState();
}

class _ObserverSubsystemBootstrapState
    extends State<ObserverSubsystemBootstrap> {
  ObserverManager? _manager;

  @override
  void initState() {
    super.initState();
    _manager = GetIt.I<ObserverManager>();
    _manager!.start();
  }

  @override
  void dispose() {
    _manager?.stop();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}

