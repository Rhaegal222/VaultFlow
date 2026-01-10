import 'guard_result.dart';
import 'guard_context.dart';

/// Interfaccia base di una guardia dichiarativa.
/// Le guardie DEVONO essere:
/// - sincrone
/// - pure (no I/O, no navigazione)
/// - side-effect free
///
/// [config] è il payload proveniente dal manifest YAML “già parsato”.
/// Esempi di config:
///   - auth: 'loggedIn' | 'guest' | 'any'
///   - system: ['connection','timeOk']
///   - role: {'anyOf':['admin','hr']}
abstract class RouteGuard {
  /// Nome simbolico della guardia (es. 'auth', 'system', 'role')
  String get type;

  /// Valuta l’accesso in base al [config] e al [context].
  GuardResult evaluate({
    required dynamic config,
    required GuardContext context,
  });
}
