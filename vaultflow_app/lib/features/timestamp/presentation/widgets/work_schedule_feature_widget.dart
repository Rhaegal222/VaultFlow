import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/dashboard/presentation/widgets/presence_card.dart';

class WorkScheduleFeatureWidget extends StatelessWidget {
  const WorkScheduleFeatureWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<UserProfileCubit, UserProfileState>(
      builder: (context, state) {
        if (state is! UserProfileLoaded) return const SizedBox.shrink();

        final orari = state.user.dipendente?.orariLavorativi ?? [];
        if (orari.isEmpty) return const SizedBox.shrink();

        final presSlots = orari.map((o) => [o.start, o.end]).toList();
        return PresenceCard.fromRaw(rawSlots: presSlots);
      },
    );
  }
}

