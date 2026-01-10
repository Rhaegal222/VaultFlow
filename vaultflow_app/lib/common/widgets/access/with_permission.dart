import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';

/// A widget that conditionally renders its [child] based on the user's permissions.
///
/// If the user has the required [permission], the [child] is rendered.
/// Otherwise, the [fallback] widget is rendered (defaults to [SizedBox.shrink]).
class WithPermission extends StatelessWidget {
  final String permission;
  final Widget child;
  final Widget fallback;

  const WithPermission({
    super.key,
    required this.permission,
    required this.child,
    this.fallback = const SizedBox.shrink(),
  });

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<UserProfileCubit, UserProfileState>(
      builder: (context, state) {
        if (state is! UserProfileLoaded) {
          return fallback;
        }

        final hasPermission = state.user.permissions.contains(permission);

        if (hasPermission) {
          return child;
        } else {
          return fallback;
        }
      },
    );
  }
}

