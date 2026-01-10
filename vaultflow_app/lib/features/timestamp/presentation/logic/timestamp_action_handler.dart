import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';

class TimestampActionHandler {
  final BuildContext context;
  final bool forceOffline;

  TimestampActionHandler({
    required this.context,
    this.forceOffline = false,
  });

  Future<void> handleRawStampAction(TimestampCubitState state) async {
    final cubit = context.read<TimestampCubit>();
    bool isStamped = false;
    if (state is TimestampLoaded) {
      isStamped = state.state.isActive;
    }

    if (!isStamped) {
      await _performStart(cubit);
    } else {
      await _performStop(cubit);
    }
  }

  Future<void> handleJustificationAction(TimestampCubitState state) async {
    bool isForLateArrival = false;
    if (state is TimestampLoaded) {
      isForLateArrival =
          state.state.requiredJustification == JustificationType.lateEntry;
    }

    final cubit = context.read<TimestampCubit>();
    final reason = await ControlDialog.showTextInput(
      context,
      title: isForLateArrival
          ? context.l10n.dashboard_justifyDelayTitle
          : context.l10n.dashboard_justifyExitTitle,
      message: context.l10n.dashboard_enterReasonMessage,
      hintText: context.l10n.dashboard_enterReasonHint,
      maxLines: 3,
      validator: (value) {
        if (value == null || value.trim().isEmpty) {
          return context.l10n.dashboard_reasonRequired;
        }
        if (value.trim().length < 3) {
          return context.l10n.dashboard_reasonTooShort;
        }
        return null;
      },
    );

    if (reason != null && reason.trim().isNotEmpty) {
      await cubit.saveJustification(reason);
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(context.l10n.dashboard_justificationSaved)),
      );
    }
  }

  Future<void> _performStart(TimestampCubit cubit) async {
    await cubit.startTimestamp(
      forceOffline: forceOffline,
      notificationTitle: context.l10n.timestamp_notification_shiftStartedTitle,
      notificationBody: context.l10n.timestamp_notification_shiftStartedBody,
    );
  }

  Future<void> _performStop(TimestampCubit cubit) async {
    // Get user data from UserProfileCubit
    final userProfileState = context.read<UserProfileCubit>().state;
    final workingHours = userProfileState is UserProfileLoaded
        ? userProfileState.user.dipendente?.orariLavorativi
        : null;

    // Only check for early exit if it's a standard WORK shift
    bool isWorkShift = false;
    if (cubit.state is TimestampLoaded) {
      final loaded = cubit.state as TimestampLoaded;
      isWorkShift = loaded.state.activeTimestamp?.type == TimestampType.work;
    }

    // Check if it is a working day (weekend/holiday logic)
    bool isWorkingDay = true;
    if (cubit.state is TimestampLoaded) {
      final loaded = cubit.state as TimestampLoaded;
      if (loaded.dailyUpdate != null) {
        isWorkingDay = loaded.dailyUpdate!.isWorkingDay;
      }
    }

    if (isWorkingDay && isWorkShift && workingHours != null) {
      final scheduledEnd = await cubit.checkEarlyExit(workingHours);
      if (scheduledEnd != null) {
        if (!context.mounted) return;
        final now = TimeOfDay.fromDateTime(DateTime.now()).format(context);
        final sched = TimeOfDay.fromDateTime(scheduledEnd).format(context);

        final confirmed = await ControlDialog.showConfirmation(
          context,
          title: context.l10n.dashboard_earlyExitTitle,
          message: context.l10n.dashboard_earlyExitMessage(now, sched),
        );

        if (!confirmed) return;
      }
    }

    await cubit.stopTimestamp(
      forceOffline: forceOffline,
      notificationTitle: context.l10n.timestamp_notification_shiftStoppedTitle,
      notificationBody: context.l10n.timestamp_notification_shiftStoppedBody,
    );
    if (!context.mounted) return;

    // Check if error requires justification
    if (cubit.state is TimestampError) {
      final error = (cubit.state as TimestampError).message;
      // Check if error is about missing justification (backend specific message)
      if (error.toLowerCase().contains('giustificazione') ||
          error.toLowerCase().contains('orari di lavoro mancanti')) {
        final reason = await ControlDialog.showTextInput(
          context,
          title: context.l10n.dashboard_justificationRequiredTitle,
          message: context.l10n.dashboard_justificationRequiredMessage,
          hintText: context.l10n.dashboard_enterReasonHint,
        );

        if (reason != null && reason.isNotEmpty) {
          await cubit.stopTimestamp(
            justification: reason,
            forceOffline: forceOffline,
            notificationTitle:
                context.l10n.timestamp_notification_shiftStoppedTitle,
            notificationBody:
                context.l10n.timestamp_notification_shiftStoppedBody,
          );
        }
      }
    }
  }
}

