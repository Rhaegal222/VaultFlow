import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_status_widget.dart';

class DailyStatusFeatureWidget extends StatelessWidget {
  const DailyStatusFeatureWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<TimestampCubit, TimestampCubitState>(
      builder: (context, state) {
        if (state is TimestampLoaded && state.dailyUpdate != null) {
          return DailyStatusWidget(dailyUpdate: state.dailyUpdate);
        }
        return const SizedBox.shrink();
      },
    );
  }
}

