import 'package:flutter/foundation.dart';

/// Esito di una valutazione di guardia.
/// - allow=true  → accesso consentito
/// - allow=false → accesso negato; reason e/o redirectTo spiegano il perché/dove
@immutable
class GuardResult {
  final bool allow;
  final String? reason; // es. 'auth_required', 'no_connection'

  const GuardResult._(this.allow, this.reason);

  const GuardResult.allow() : this._(true, null);

  const GuardResult.deny({
    String? reason,
  }) : this._(false, reason);

  bool get isAllowed => allow;
  bool get isDenied => !allow;

  @override
  String toString() => 'GuardResult(allow=$allow, reason=$reason)';

  /// Utilità: nega con reason standard e redirect opzionale.
  static GuardResult denyReason(
    String reason,
  ) =>
      GuardResult.deny(
        reason: reason,
      );
}
