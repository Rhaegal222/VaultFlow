import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_stamp_card.dart';
import 'package:vaultflow_app/features/timestamp/presentation/extensions/timestamp_type_extensions.dart';

class DailyStampsBuilder extends StatelessWidget {
  final TimestampCubitState timestampState;
  final UserProfileState userProfileState;

  const DailyStampsBuilder({
    super.key,
    required this.timestampState,
    required this.userProfileState,
  });

  @override
  Widget build(BuildContext context) {
    // Get user data from UserProfileState
    final legacyOrari = userProfileState is UserProfileLoaded
        ? (userProfileState as UserProfileLoaded)
            .user
            .dipendente
            ?.orariLavorativi
        : null;

    // Map legacy to domain
    final workSchedules = legacyOrari
        ?.map((o) => WorkSchedule(start: o.start, end: o.end))
        .toList();

    List<SlotInfo> slots = [];
    bool isOffline = false;

    if (timestampState is TimestampLoaded) {
      final state = (timestampState as TimestampLoaded).state;
      isOffline = state.isOffline;

      // Combine dailyTimestamps with activeTimestamp (backend now separates them)
      final allTimestamps = <Timestamp>[...state.dailyTimestamps];

      // Add active timestamp if it exists and isn't already in the list
      if (state.activeTimestamp != null) {
        final activeId = state.activeTimestamp!.id;
        if (!allTimestamps.any((t) => t.id == activeId)) {
          allTimestamps.add(state.activeTimestamp!);
        }
      }

      // Sort by start time
      allTimestamps.sort((a, b) => a.start.compareTo(b.start));

      final activeId = state.activeTimestamp?.id;

      slots = allTimestamps.map((t) {
        final isActive = t.id == activeId;
        final inTime = DateFormat('HH:mm').format(t.start);

        // If it's the active timestamp, force outTime to placeholder
        // regardless of what the API returns (API might return end=start)
        final outTime = isActive
            ? '--:--'
            : (t.end != null ? DateFormat('HH:mm').format(t.end!) : '--:--');

        return SlotInfo(
          label: t.type.localizedDescription(context),
          inTime: inTime,
          outTime: outTime,
          startDateTime: t.start,
          endDateTime: t.end,
          type: t.type,
        );
      }).toList();
    }

    return DailyStampsCard(
      slots: slots,
      workSchedules: workSchedules,
      isOffline: isOffline,
    );
  }
}

