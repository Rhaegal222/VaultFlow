// lib/app/routing/guards/core/guard_registry.dart
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/auth_guard.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/feature_flag_guard.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/role_guard.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/system_guard.dart';
import 'guard_interface.dart';

/// Registry centralizzato per tutte le guardie di routing.
/// Consente di risolvere una guardia a partire dal suo `type`.
class GuardRegistry {
  GuardRegistry._();
  static final GuardRegistry I = GuardRegistry._();
  final Map<String, RouteGuard> _guards = <String, RouteGuard>{};

  /// Mapping dei redirect predefiniti per i "reason" restituiti dalle guardie.
  final Map<String, String> defaultRedirects = <String, String>{
    // Auth
    'auth_required': '/login',
    'guest_only': '/dashboard',

    // System
    'no_connection': '/error-connection',
    'manual_offline': '/error-server-unreachable/timestamp-offline',
    'time_sync_error': '/error-time',
    'location_services_off': '/error-location',
    'location_permission_denied': '/error-location-permission',

    // Access control
    'forbidden': '/dashboard',

    // Fallback
    'generic': '/error-connection',
  };

  /// Registra o sostituisce una guardia.
  void register(RouteGuard guard) {
    _guards[guard.type] = guard;
  }

  /// Registra tutte le guardie di default (da chiamare in fase di bootstrap).
  void registerDefaults() {
    register(AuthGuard());
    register(SystemGuard());
    register(FeatureFlagGuard());
    register(RoleGuard());
  }

  /// Rimuove una guardia.
  void unregister(String type) {
    _guards.remove(type);
  }

  /// Recupera la guardia per tipo.
  RouteGuard? get(String type) => _guards[type];

  /// Risolve il redirect da un reason (con fallback a 'generic').
  String resolveRedirect(String? reason) {
    final target = defaultRedirects[reason] ?? defaultRedirects['generic']!;
    return target;
  }

  /// Verifica quali guardie mancano (utile in test).
  @visibleForTesting
  Iterable<String> missingGuards(Iterable<String> requiredTypes) sync* {
    for (final t in requiredTypes) {
      if (!_guards.containsKey(t)) yield t;
    }
  }
}

