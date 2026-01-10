import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/auth/domain/entities/policy.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/app_shell_user_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';

/// A widget that conditionally renders its [child] based on the provided [policy].
///
/// If the current user satisfies the [policy], the [child] is rendered.
/// Otherwise, the [fallback] widget is rendered (defaults to [SizedBox.shrink]).
///
/// Uses AppShellUserCubit which maintains user data during refreshes.
class PolicyGate extends StatelessWidget {
  final Policy policy;
  final Widget child;
  final Widget fallback;

  const PolicyGate({
    super.key,
    required this.policy,
    required this.child,
    this.fallback = const SizedBox.shrink(),
  });

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<AppShellUserCubit, UserProfileState>(
      builder: (context, state) {
        if (state is! UserProfileLoaded) {
          return fallback;
        }

        if (policy.check(state.user)) {
          return child;
        } else {
          return fallback;
        }
      },
    );
  }

  bool isVisible(BuildContext context) {
    final state = context.read<AppShellUserCubit>().state;
    if (state is! UserProfileLoaded) {
      // If fallback is SizedBox.shrink (default), it's not visible.
      // If fallback is something else, we assume it's visible.
      return fallback is! SizedBox;
    }

    if (policy.check(state.user)) {
      return true;
    } else {
      return fallback is! SizedBox;
    }
  }
}

