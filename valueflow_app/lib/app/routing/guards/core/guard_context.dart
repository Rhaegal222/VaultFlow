// lib/app/routing/guards/core/guard_context.dart
import 'package:flutter/foundation.dart';

@immutable
class GuardContext {
  // Stato autenticazione
  final bool loggedIn;

  // True se la location corrente è una pagina d'errore
  final bool isOnErrorPage;

  // Ultima rotta “valida” non di errore
  final String lastGoodRoute;

  // (Opzionale) rotta corrente completa, utile per logging/diagnostica
  final String currentPath;

  // Feature flags disponibili
  final Map<String, bool> featureFlags;

  // Ruoli
  final Set<String> roles;

  // Permessi
  final Set<String> permissions;

  // System issue code (e.g. 'no_connection', 'time_sync_error')
  // Used by SystemGuard to determine if system checks pass
  final String? systemIssueCode;

  // Spazio per estensioni future
  final Map<String, Object?> extras;

  const GuardContext({
    required this.loggedIn,
    required this.isOnErrorPage,
    required this.lastGoodRoute,
    required this.permissions,
    String? currentPath,
    Map<String, bool>? featureFlags,
    Set<String>? roles,
    this.systemIssueCode,
    Map<String, Object?>? extras,
  })  : currentPath = currentPath ?? '',
        featureFlags = featureFlags ?? const {},
        roles = roles ?? const {},
        extras = extras ?? const {};

  // Alias usati dalle guardie
  String get path => currentPath;
  bool get isErrorRoute => isOnErrorPage;

  GuardContext copyWith({
    bool? loggedIn,
    bool? isOnErrorPage,
    String? lastGoodRoute,
    String? currentPath,
    Map<String, bool>? featureFlags,
    Set<String>? roles,
    Set<String>? permissions,
    String? systemIssueCode,
    Map<String, Object?>? extras,
  }) {
    return GuardContext(
      loggedIn: loggedIn ?? this.loggedIn,
      permissions: permissions ?? this.permissions,
      isOnErrorPage: isOnErrorPage ?? this.isOnErrorPage,
      lastGoodRoute: lastGoodRoute ?? this.lastGoodRoute,
      currentPath: currentPath ?? this.currentPath,
      featureFlags: featureFlags ?? this.featureFlags,
      roles: roles ?? this.roles,
      systemIssueCode: systemIssueCode ?? this.systemIssueCode,
      extras: extras ?? this.extras,
    );
  }
}
