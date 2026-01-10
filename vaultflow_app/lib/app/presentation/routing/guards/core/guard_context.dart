// lib/app/routing/guards/core/guard_context.dart
import 'package:flutter/foundation.dart';

@immutable
class GuardContext {
  // Stato autenticazione
  final bool loggedIn;

  // Codice issue di sistema corrente (null = tutto OK)
  final String? systemIssueCode;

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

  // Spazio per estensioni future
  final Map<String, Object?> extras;

  // Debug backdoor
  final bool isDebugUnlocked;

  const GuardContext({
    required this.loggedIn,
    required this.systemIssueCode,
    required this.isOnErrorPage,
    required this.lastGoodRoute,
    required this.permissions,
    String? currentPath,
    Map<String, bool>? featureFlags,
    Set<String>? roles,
    Map<String, Object?>? extras,
    this.isDebugUnlocked = false,
  })  : currentPath = currentPath ?? '',
        featureFlags = featureFlags ?? const {},
        roles = roles ?? const {},
        extras = extras ?? const {};

  // Alias usati dalle guardie
  String get path => currentPath;
  bool get isErrorRoute => isOnErrorPage;

  GuardContext copyWith({
    bool? loggedIn,
    String? systemIssueCode,
    bool? isOnErrorPage,
    String? lastGoodRoute,
    String? currentPath,
    Map<String, bool>? featureFlags,
    Set<String>? roles,
    Set<String>? permissions,
    Map<String, Object?>? extras,
    bool? isDebugUnlocked,
  }) {
    return GuardContext(
      loggedIn: loggedIn ?? this.loggedIn,
      permissions: permissions ?? this.permissions,
      systemIssueCode: systemIssueCode ?? this.systemIssueCode,
      isOnErrorPage: isOnErrorPage ?? this.isOnErrorPage,
      lastGoodRoute: lastGoodRoute ?? this.lastGoodRoute,
      currentPath: currentPath ?? this.currentPath,
      featureFlags: featureFlags ?? this.featureFlags,
      roles: roles ?? this.roles,
      extras: extras ?? this.extras,
      isDebugUnlocked: isDebugUnlocked ?? this.isDebugUnlocked,
    );
  }
}
