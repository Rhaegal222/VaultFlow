import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/extensions/permission_localization.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_activity_details_sheet.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/display/bento_card.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/daily_update.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';

class DailyStatusWidget extends StatelessWidget {
  final DailyUpdate? dailyUpdate;

  const DailyStatusWidget({
    super.key,
    this.dailyUpdate,
  });

  @override
  Widget build(BuildContext context) {
    final update = dailyUpdate;
    if (update == null) return const SizedBox.shrink();

    Widget? permissionCard;
    if (update.permission != null) {
      permissionCard = _buildPermissionCard(context, update.permission!);
    }

    Widget? activityCard;
    if (update.activity != null) {
      activityCard = _buildActivityCard(context, update.activity!);
    }

    if (permissionCard != null && activityCard != null) {
      return ControlRow(
        children: [activityCard, permissionCard],
      );
    }

    if (permissionCard != null) return permissionCard;
    if (activityCard != null) return activityCard;

    return const SizedBox.shrink();
  }

  Widget _buildPermissionCard(BuildContext context, Permission permission) {
    final isIllness = permission.type == PermissionType.illness;

    final range = isIllness
        ? ''
        : _formatDateRange(
            permission.activityStartDate, permission.activityEndDate);

    final status = permission.localizedStatus(context);

    // Determine color based on type
    String colorGroup = 'amber';
    if (permission.type == PermissionType.illness) {
      colorGroup = 'orange';
    } else if (permission.type == PermissionType.vacation) {
      colorGroup = 'orange'; // Similar to illness/absence
    } else if (permission.type == PermissionType.leave ||
        permission.type == PermissionType.hourlyLeave) {
      colorGroup = 'purple';
    }

    final subtitle = isIllness ? status : '$range\n$status';

    return BentoCard(
      title: _getPermissionTypeDescription(context, permission.type),
      subtitle: subtitle,
      icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
      colorGroup: colorGroup,
      onTap: null,
    );
  }

  Widget _buildActivityCard(BuildContext context, Activity activity) {
    final range =
        _formatDateRange(activity.planning?.start, activity.planning?.end);

    final StringBuffer subtitle = StringBuffer();
    subtitle.write(range);

    if (activity.job != null) {
      if (activity.job!.customer != null) {
        subtitle.write('\n${activity.job!.customer!.name}');
      }
      subtitle.write('\n${activity.job!.description}');
    } else if (activity.type != null) {
      subtitle.write('\n${activity.type!.description}');
    }

    return BentoCard(
      title: context.l10n.timestamp_plannedActivity,
      subtitle: subtitle.toString(),
      icon: PhosphorIcons.clipboardText(PhosphorIconsStyle.light),
      colorGroup: 'blue',
      onTap: () => DailyActivityDetailsSheet.show(context, activity),
    );
  }

  String _formatDateRange(DateTime? start, DateTime? end) {
    if (start == null) return '--:--';
    final s =
        '${start.hour.toString().padLeft(2, '0')}:${start.minute.toString().padLeft(2, '0')}';
    if (end == null) return s;
    final e =
        '${end.hour.toString().padLeft(2, '0')}:${end.minute.toString().padLeft(2, '0')}';
    return '$s - $e';
  }

  String _getPermissionTypeDescription(
      BuildContext context, PermissionType type) {
    switch (type) {
      case PermissionType.illness:
        return context.l10n.timestamp_permission_illness;
      case PermissionType.vacation:
        return context.l10n.timestamp_permission_vacation;
      case PermissionType.hourlyLeave:
        return context.l10n.timestamp_permission_hourlyLeave;
      case PermissionType.leave:
        return context.l10n.timestamp_permission_leave;
      case PermissionType.other:
        return context.l10n.timestamp_permission_other;
    }
  }
}

