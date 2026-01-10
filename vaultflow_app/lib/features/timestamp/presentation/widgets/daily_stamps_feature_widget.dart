import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_stamps_builder.dart';

class DailyStampsFeatureWidget extends StatelessWidget {
  const DailyStampsFeatureWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<TimestampCubit, TimestampCubitState>(
      builder: (context, timestampState) {
        return BlocBuilder<UserProfileCubit, UserProfileState>(
          builder: (context, userProfileState) {
            return DailyStampsBuilder(
              timestampState: timestampState,
              userProfileState: userProfileState,
            );
          },
        );
      },
    );
  }
}

