import '../core/guard_interface.dart';
import '../core/guard_context.dart';
import '../core/guard_result.dart';

/* Guardia "role"
Config accettata:
  - String: 'admin'
  - List<String>: ['admin','hr']  → implicito ALL
  - Map:
      { anyOf: ['a','b'] }  → almeno uno
      { allOf: ['a','b'] }  → tutti
*/
class RoleGuard implements RouteGuard {
  @override
  String get type => 'role';

  @override
  GuardResult evaluate({
    required dynamic config,
    required GuardContext context,
  }) {
    final roles = context.roles;

    if (config is String) {
      return roles.contains(config)
          ? const GuardResult.allow()
          : const GuardResult.deny(reason: 'forbidden');
    }

    if (config is List) {
      // Implicito: ALL
      for (final r in config.whereType<String>()) {
        if (!roles.contains(r)) return const GuardResult.deny(reason: 'forbidden');
      }
      return const GuardResult.allow();
    }

    if (config is Map) {
      final any = config['anyOf'];
      final all = config['allOf'];

      if (any is List) {
        for (final r in any.whereType<String>()) {
          if (roles.contains(r)) return const GuardResult.allow();
        }
        return const GuardResult.deny(reason: 'forbidden');
      }

      if (all is List) {
        for (final r in all.whereType<String>()) {
          if (!roles.contains(r)) return const GuardResult.deny(reason: 'forbidden');
        }
        return const GuardResult.allow();
      }
    }

    // Config non riconosciuta → fallback prudente
    return const GuardResult.deny(reason: 'forbidden');
  }
}
