// lib/features/system_health/data/services/check_policy_service.dart

import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

/// Service for evaluating check policies
class CheckPolicyService {
  final AuthRepository authRepository;

  const CheckPolicyService({required this.authRepository});

  /// Check if a check should run based on policy
  bool shouldRunCheck({
    required CheckPolicy policy,
  }) {
    return policy.shouldRun(authRepository);
  }
}

/// Base class for check policies
abstract class CheckPolicy {
  const CheckPolicy();

  bool shouldRun(AuthRepository authRepository);
  String get description;
}

/// Policy that always runs the check
class AlwaysCheckPolicy extends CheckPolicy {
  const AlwaysCheckPolicy();

  @override
  bool shouldRun(AuthRepository authRepository) => true;

  @override
  String get description => 'Always';
}

/// Policy that only runs when user is authenticated
class AuthenticatedCheckPolicy extends CheckPolicy {
  const AuthenticatedCheckPolicy();

  @override
  bool shouldRun(AuthRepository authRepository) {
    return authRepository.currentUser != null;
  }

  @override
  String get description => 'Authenticated only';
}

/// Policy that combines multiple policies with AND logic
class CompositeCheckPolicy extends CheckPolicy {
  final List<CheckPolicy> policies;

  const CompositeCheckPolicy(this.policies);

  @override
  bool shouldRun(AuthRepository authRepository) {
    return policies.every((policy) => policy.shouldRun(authRepository));
  }

  @override
  String get description => 'Composite (${policies.length} policies)';
}

/// Custom policy with a predicate function
class CustomCheckPolicy extends CheckPolicy {
  final bool Function(AuthRepository) predicate;
  final String _description;

  const CustomCheckPolicy(this.predicate, this._description);

  @override
  bool shouldRun(AuthRepository authRepository) => predicate(authRepository);

  @override
  String get description => _description;
}

