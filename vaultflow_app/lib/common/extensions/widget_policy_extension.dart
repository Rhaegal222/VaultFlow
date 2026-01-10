import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/access/policy_gate.dart';
import 'package:vaultflow_app/features/auth/domain/entities/policy.dart';

/// Extensions on [Widget] to easily wrap them with [PolicyGate].
extension WidgetPolicyExtension on Widget {
  /// Wraps this widget with a [PolicyGate] using the provided [policy].
  Widget withPolicy(Policy policy,
      {Widget fallback = const SizedBox.shrink()}) {
    return PolicyGate(
      policy: policy,
      fallback: fallback,
      child: this,
    );
  }

  /// Wraps this widget with a [PolicyGate] requiring the specified [permission].
  Widget withPermission(String permission,
      {Widget fallback = const SizedBox.shrink()}) {
    return PolicyGate(
      policy: PermissionPolicy(permission),
      fallback: fallback,
      child: this,
    );
  }

  /// Wraps this widget with a [PolicyGate] requiring the specified [role].
  Widget withRole(String role, {Widget fallback = const SizedBox.shrink()}) {
    return PolicyGate(
      policy: RolePolicy(role),
      fallback: fallback,
      child: this,
    );
  }

  /// Wraps this widget with a [PolicyGate] requiring ANY of the specified [policies].
  Widget withAnyPolicy(List<Policy> policies,
      {Widget fallback = const SizedBox.shrink()}) {
    return PolicyGate(
      policy: AnyPolicy(policies),
      fallback: fallback,
      child: this,
    );
  }

  /// Wraps this widget with a [PolicyGate] requiring ALL of the specified [policies].
  Widget withAllPolicy(List<Policy> policies,
      {Widget fallback = const SizedBox.shrink()}) {
    return PolicyGate(
      policy: AllPolicy(policies),
      fallback: fallback,
      child: this,
    );
  }
}

