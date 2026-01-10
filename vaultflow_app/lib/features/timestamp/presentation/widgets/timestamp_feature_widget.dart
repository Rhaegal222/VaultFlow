import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/action_button_builder.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_stamps_builder.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_status_widget.dart';
import 'package:vaultflow_app/features/timestamp/presentation/logic/timestamp_action_handler.dart';

class TimestampFeatureWidget extends StatefulWidget {
  final bool forceOffline;

  const TimestampFeatureWidget({
    super.key,
    this.forceOffline = false,
  });

  @override
  State<TimestampFeatureWidget> createState() => _TimestampFeatureWidgetState();
}

class _TimestampFeatureWidgetState extends State<TimestampFeatureWidget> {
  bool _isButtonDisabled = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _initTimestamp();
    });
  }

  @override
  void didUpdateWidget(TimestampFeatureWidget oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.forceOffline != oldWidget.forceOffline) {
      _initTimestamp();
    }
  }

  Future<void> _initTimestamp() async {
    if (!mounted) return;
    await context.read<TimestampCubit>().loadState(
          forceOffline: widget.forceOffline,
          notificationTitle:
              context.l10n.timestamp_notification_shiftStartedTitle,
          notificationBody:
              context.l10n.timestamp_notification_shiftStartedBody,
        );
  }

  @override
  Widget build(BuildContext context) {
    // Note: Error handling is done in TimestampPage with proper localization
    return BlocBuilder<TimestampCubit, TimestampCubitState>(
      builder: (context, state) {
        return Column(
          children: [
            if (state is TimestampLoaded)
              DailyStatusWidget(dailyUpdate: state.dailyUpdate),
            _buildDailyStamps(context, state),
            _buildActionButtons(context, state),
          ],
        );
      },
    );
  }

  Widget _buildDailyStamps(BuildContext context, TimestampCubitState state) {
    // Get user data from UserProfileCubit
    final userProfileState = context.watch<UserProfileCubit>().state;

    return DailyStampsBuilder(
      timestampState: state,
      userProfileState: userProfileState,
    );
  }

  Widget _buildActionButtons(BuildContext context, TimestampCubitState state) {
    bool isStamped = false;
    bool isOfflineMode = false;
    JustificationType? requiredJustification;
    bool hasPendingOperations = false;
    final bool isLoading = state is TimestampLoading;

    if (state is TimestampLoaded) {
      isStamped = state.state.isActive;
      isOfflineMode = state.state.isOffline;
      requiredJustification = state.state.requiredJustification;
      hasPendingOperations = state.offlineStatus?.hasPendingOperations ?? false;
    }

    // Logic handler
    final handler = TimestampActionHandler(
        context: context, forceOffline: widget.forceOffline);

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 20.0),
      child: ActionButtonBuilder(
        isStamped: isStamped,
        isOfflineMode: isOfflineMode,
        requiredJustification: requiredJustification,
        isLoading: isLoading,
        isDisabled: _isButtonDisabled,
        onStamp: () async {
          if (_isButtonDisabled) return;
          setState(() => _isButtonDisabled = true);
          try {
            await handler.handleRawStampAction(state);
          } finally {
            if (mounted) setState(() => _isButtonDisabled = false);
          }
        },
        onJustify: () => handler.handleJustificationAction(state),
        hasPendingOperations: hasPendingOperations,
      ).build(context),
    );
  }
}

