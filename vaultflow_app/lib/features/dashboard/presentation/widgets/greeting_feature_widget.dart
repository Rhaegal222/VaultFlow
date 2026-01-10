import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/dashboard/presentation/widgets/greeting_widget.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';

class GreetingFeatureWidget extends StatelessWidget {
  const GreetingFeatureWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<UserProfileCubit, UserProfileState>(
      builder: (context, userState) {
        return BlocBuilder<TimestampCubit, TimestampCubitState>(
          builder: (context, timestampState) {
            String name = context.l10n.dashboard_defaultUser;
            int anomalyPercentage = 0;

            if (userState is UserProfileLoaded) {
              name = userState.user.dipendente?.firstName ??
                  userState.user.name ??
                  context.l10n.dashboard_defaultUser;
              ;
            }

            if (timestampState is TimestampLoaded) {
              anomalyPercentage = timestampState.state.anomalyPercentage;
            }

            return GreetingWidget(
              userName: name,
              anomalyPercentage: anomalyPercentage,
            );
          },
        );
      },
    );
  }
}

