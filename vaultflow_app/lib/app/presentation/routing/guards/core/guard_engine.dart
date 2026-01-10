// lib/app/guard/guard_engine.dart

import 'guard_context.dart';
import 'guard_registry.dart';
import 'guard_result.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

class GuardEngine {
  GuardEngine({GuardRegistry? registry, LogMessageUseCase? logger})
      : _registry = registry ?? GuardRegistry.I,
        _logger = logger ?? GetIt.I<LogMessageUseCase>();

  final GuardRegistry _registry;
  final LogMessageUseCase _logger;
  static const _source = 'GuardEngine';

  String? evaluate({
    required dynamic specs,
    required GuardContext context,
    String? routePath,
  }) {
    final from = _fmtRoute(routePath);

    final res = _eval(specs, context);

    if (res.isAllowed) {
      return null;
    }

    final to = _registry.resolveRedirect(res.reason);
    _logger.warning(
      '↪️ Accesso negato | redirect: $from → ${_fmtRoute(to)} | motivo=${res.reason}',
      loggerName: _source,
    );
    return to;
  }

  GuardResult _eval(dynamic node, GuardContext ctx) {
    if (node == null) return const GuardResult.allow();
    if (node is List) return _evaluateList(node, ctx);
    if (node is Map) return _evaluateMap(node, ctx);
    if (node is String) return _evaluateString(node, ctx);
    return GuardResult.denyReason('generico');
  }

  GuardResult _evaluateList(List node, GuardContext ctx) {
    for (final child in node) {
      final r = _eval(child, ctx);
      if (r.isDenied) return r;
    }
    return const GuardResult.allow();
  }

  GuardResult _evaluateMap(Map node, GuardContext ctx) {
    if (node.containsKey('allOf')) {
      return _evaluateAllOf(node['allOf'], ctx);
    }
    if (node.containsKey('anyOf')) {
      return _evaluateAnyOf(node['anyOf'], ctx);
    }
    if (node.containsKey('not')) {
      return _evaluateNot(node['not'], ctx);
    }

    // Foglia estesa {type:'auth', config:'required'}
    if (node.containsKey('type')) {
      final type = node['type']?.toString() ?? '';
      final config = node['config'];
      return _evaluateLeaf(type: type, config: config, context: ctx);
    }

    // Foglia compatta {auth:'required'}
    if (node.length == 1) {
      final entry = node.entries.first;
      final type = entry.key.toString();
      final config = entry.value;
      return _evaluateLeaf(type: type, config: config, context: ctx);
    }

    return GuardResult.denyReason('generico');
  }

  GuardResult _evaluateAllOf(dynamic list, GuardContext ctx) {
    if (list is! List) return GuardResult.denyReason('generico');
    for (final child in list) {
      final r = _eval(child, ctx);
      if (r.isDenied) return r;
    }
    return const GuardResult.allow();
  }

  GuardResult _evaluateAnyOf(dynamic list, GuardContext ctx) {
    if (list is! List) return GuardResult.denyReason('generico');
    GuardResult? lastDeny;
    for (final child in list) {
      final r = _eval(child, ctx);
      if (r.isAllowed) return r;
      lastDeny = r;
    }
    return lastDeny ?? GuardResult.denyReason('generico');
  }

  GuardResult _evaluateNot(dynamic node, GuardContext ctx) {
    final inner = _eval(node, ctx);
    return inner.isAllowed
        ? GuardResult.denyReason('forbidden')
        : const GuardResult.allow();
  }

  GuardResult _evaluateString(String node, GuardContext ctx) {
    final raw = node.trim();
    if (raw.isEmpty) return const GuardResult.allow();
    final idx = raw.indexOf(':');
    final type = (idx < 0) ? raw : raw.substring(0, idx);
    final config = (idx < 0) ? null : raw.substring(idx + 1);
    return _evaluateLeaf(type: type, config: config, context: ctx);
  }

  GuardResult _evaluateLeaf({
    required String type,
    required dynamic config,
    required GuardContext context,
  }) {
    final guard = _registry.get(type);
    if (guard == null) {
      _logger.warning(
        '❓ Tipo di guardia sconosciuto: $type (ignoro → consento)',
        loggerName: _source,
      );
      return const GuardResult.allow();
    }

    try {
      final r = guard.evaluate(config: config, context: context);
      if (r.isDenied) {
        _logger.warning('🚧 Guardia "$type": NEGATO | motivo=${r.reason}',
            loggerName: _source);
      }
      return r;
    } catch (e, st) {
      _logger.error('Errore durante la guardia "$type"',
          error: e, stackTrace: st, loggerName: _source);
      return GuardResult.denyReason('generico');
    }
  }

  static String _fmtRoute(String? path) =>
      (path == null || path.isEmpty) ? '(n/d)' : path;
}

