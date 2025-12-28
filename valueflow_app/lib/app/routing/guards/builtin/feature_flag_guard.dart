import '../core/guard_interface.dart';
import '../core/guard_context.dart';
import '../core/guard_result.dart';

/// Guardia "feature_flag"
///
/// Config accettata:
/// - String: `"featureX"`
///   → richiede che il flag sia abilitato.
///
/// - `List<String>`: `["a", "b"]`
///   → richiede che **tutti** i flag siano abilitati.
///
/// - Map:
///   `{ "enabled": "featureX" }`
///      → singolo flag obbligatorio TRUE
///
///   `{ "anyOf": ["a","b"] }`
///      → almeno uno TRUE
///
///   `{ "allOf": ["a","b"] }`
///      → tutti TRUE
class FeatureFlagGuard implements RouteGuard {
  @override
  String get type => 'feature_flag';

  @override
  GuardResult evaluate({
    required dynamic config,
    required GuardContext context,
  }) {
    final flags = context.featureFlags;

    bool isEnabled(String key) => flags[key] == true;

    // Caso: singolo flag come stringa
    if (config is String) {
      return isEnabled(config)
          ? const GuardResult.allow()
          : const GuardResult.deny(reason: 'feature_disabled');
    }

    // Caso: lista di flag → ALL obbligatori
    if (config is List) {
      for (final k in config.whereType<String>()) {
        if (!isEnabled(k)) {
          return const GuardResult.deny(reason: 'feature_disabled');
        }
      }
      return const GuardResult.allow();
    }

    // Caso: mappa con semantica esplicita
    if (config is Map) {
      if (config.containsKey('enabled')) {
        final key = config['enabled']?.toString();
        if (key == null) {
          return const GuardResult.deny(reason: 'feature_invalid');
        }
        return isEnabled(key)
            ? const GuardResult.allow()
            : const GuardResult.deny(reason: 'feature_disabled');
      }

      if (config['anyOf'] is List) {
        final any = (config['anyOf'] as List).whereType<String>();
        for (final k in any) {
          if (isEnabled(k)) return const GuardResult.allow();
        }
        return const GuardResult.deny(reason: 'feature_disabled');
      }

      if (config['allOf'] is List) {
        final all = (config['allOf'] as List).whereType<String>();
        for (final k in all) {
          if (!isEnabled(k)) {
            return const GuardResult.deny(reason: 'feature_disabled');
          }
        }
        return const GuardResult.allow();
      }
    }

    // Config non riconosciuto
    return const GuardResult.deny(reason: 'feature_invalid');
  }
}
