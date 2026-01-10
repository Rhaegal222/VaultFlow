// lib/app/routing/guards/builtin/system_guard.dart

import '../core/guard_interface.dart';
import '../core/guard_context.dart';
import '../core/guard_result.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:vaultflow_app/app/config/feature_flags.dart';

/// Guardia "system"
/// - Valuta le precondizioni di sistema in base a `context.systemIssueCode`.
/// - Non crea redirect loop: se sei già su una error route → ALLOW.
/// - Se `systemIssueCode == null` (nessun problema noto / startup) → ALLOW.
/// - Altrimenti, se un check richiesto è in errore → DENY con `reason`
///   (il GuardRegistry mapperà il reason alla rotta d’errore corretta).
class SystemGuard implements RouteGuard {
  SystemGuard();

  @override
  String get type => 'system';

  @override
  @override
  GuardResult evaluate({
    required dynamic config,
    required GuardContext context,
  }) {
    final requiredChecks = _normalize(config);
    final issue = context.systemIssueCode; // es. 'no_connection' | null

    // 0) Controllo Prioritario: Modalità Manuale Offline
    // Se attivata, forza il redirect alla pagina offline dedicata,
    // a meno che non ci siamo già.
    final health = GetIt.I<SystemHealthCubit>();
    if (health.isManualOffline) {
      // Verifica se siamo già sulla rotta offline
      // Path atteso: /error-server-unreachable/timestamp-offline
      if (context.path.contains('/timestamp-offline')) {
        return const GuardResult.allow();
      }
      // Altrimenti nega l'accesso per forzare il redirect
      return const GuardResult.deny(reason: 'manual_offline');
    }

    // 1) Se sono già su una error-route, consento sempre
    if (context.isOnErrorPage) {
      return const GuardResult.allow();
    }

    // 2) Modalità "generica": cfg vuota ⇒ blocca qualunque issue
    if (requiredChecks.isEmpty) {
      if (issue == null) {
        return const GuardResult.allow();
      }

      // Se il problema è legato alla location ma il flag è spento, ignora e permetti l'accesso.
      if (!FeatureFlags.requireLocationPermission) {
        if (issue == 'location_services_off' ||
            issue == 'location_permission_denied') {
          return const GuardResult.allow();
        }
      }

      return GuardResult.deny(reason: issue);
    }

    // 3) Modalità "specifica": blocca solo se l’issue corrisponde a uno dei check richiesti
    for (final check in requiredChecks) {
      switch (check) {
        case 'connection':
          if (issue == 'no_connection') {
            return const GuardResult.deny(reason: 'no_connection');
          }
          break;

        case 'timeok':
        case 'time_ok':
          if (issue == 'time_sync_error') {
            return const GuardResult.deny(reason: 'time_sync_error');
          }
          break;

        case 'location':
        case 'locationok':
        case 'location_ok':
          if (!FeatureFlags.requireLocationPermission) break;

          if (issue == 'location_services_off' ||
              issue == 'location_permission_denied') {
            return GuardResult.deny(reason: issue);
          }
          break;

        default:
          // token sconosciuto: ignoro (non nego)
          break;
      }
    }

    return const GuardResult.allow();
  }

  /* Normalizza la config:
  - String → [string]
  - List<String> → List normalizzata
  - Map{requires: List<String>} → List normalizzata
  Se nulla/vuota → lista vuota (nessun vincolo esplicito).
  */
  List<String> _normalize(dynamic cfg) {
    if (cfg == null) return const [];
    if (cfg is String) return [cfg.toLowerCase().trim()];
    if (cfg is List) {
      return cfg
          .whereType<String>()
          .map((e) => e.toLowerCase().trim())
          .toList(growable: false);
    }
    if (cfg is Map && cfg['requires'] is List) {
      return (cfg['requires'] as List)
          .whereType<String>()
          .map((e) => e.toLowerCase().trim())
          .toList(growable: false);
    }
    return const [];
  }
}
