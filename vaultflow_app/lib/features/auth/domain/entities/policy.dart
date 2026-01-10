import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';

/// Abstract base class for all access policies.
abstract class Policy extends Equatable {
  const Policy();

  /// Checks if the [user] satisfies this policy.
  bool check(UserEntity user);

  @override
  List<Object?> get props => [];
}

/// A policy that requires the user to have a specific permission.
class PermissionPolicy extends Policy {
  final String permission;

  const PermissionPolicy(this.permission);

  @override
  bool check(UserEntity user) {
    return user.permissions.contains(permission);
  }

  @override
  List<Object?> get props => [permission];
}

/// A policy that requires the user to have a specific role.
class RolePolicy extends Policy {
  final String role;

  const RolePolicy(this.role);

  @override
  bool check(UserEntity user) {
    return user.roles.contains(role);
  }

  @override
  List<Object?> get props => [role];
}

/// A policy that is satisfied if ANY of the provided [policies] are satisfied (OR logic).
class AnyPolicy extends Policy {
  final List<Policy> policies;

  const AnyPolicy(this.policies);

  @override
  bool check(UserEntity user) {
    return policies.any((policy) => policy.check(user));
  }

  @override
  List<Object?> get props => [policies];
}

/// A policy that is satisfied only if ALL of the provided [policies] are satisfied (AND logic).
class AllPolicy extends Policy {
  final List<Policy> policies;

  const AllPolicy(this.policies);

  @override
  bool check(UserEntity user) {
    return policies.every((policy) => policy.check(user));
  }

  @override
  List<Object?> get props => [policies];
}

/// A policy that is always satisfied.
class AlwaysAllowPolicy extends Policy {
  const AlwaysAllowPolicy();

  @override
  bool check(UserEntity user) => true;
}

/// A policy that is never satisfied.
class AlwaysDenyPolicy extends Policy {
  const AlwaysDenyPolicy();

  @override
  bool check(UserEntity user) => false;
}

