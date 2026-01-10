// lib/app/routing/guards/builtin/auth_guard.dart
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_interface.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_context.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_result.dart';

/// Guard "auth"
/// Config accettata:
///  - 'guest' | 'guest_only' | 'public'  : consenti solo se NON loggato
///  - 'required' | 'private' | 'loggedin': consenti solo se loggato
class AuthGuard implements RouteGuard {
  AuthGuard();
  @override
  String get type => 'auth';

  @override
  GuardResult evaluate({
    required dynamic config,
    required GuardContext context,
  }) {
    final loggedIn = context.loggedIn;
    final raw = (config ?? '').toString().toLowerCase().trim();
    // supporta anche forme tipo "auth:guest" arrivate dal manifest
    final mode = raw.startsWith('auth:') ? raw.substring(5) : raw;

    switch (mode) {
      case 'guest':
      case 'guest_only':
      case 'public':
        // Utente loggato su rotta solo-guest: nega con reason "guest_only"
        return loggedIn
            ? const GuardResult.deny(reason: 'guest_only')
            : const GuardResult.allow();

      case 'required':
      case 'private':
      case 'loggedin':
        // Utente non loggato su rotta privata: nega con reason "auth_required"
        return !loggedIn
            ? const GuardResult.deny(reason: 'auth_required')
            : const GuardResult.allow();

      default:
        // Config sconosciuta: non bloccare
        return const GuardResult.allow();
    }
  }
}

