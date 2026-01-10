import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/display/avatar_group_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/card_control.dart';
import 'package:vaultflow_app/common/widgets/controls/chips/chips.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';

/// ActivityCard - ACTIVITY_UI_PROTOCOL_V1
///
/// Compact card design showing activity summary with:
/// - Activity type chip (top-left, outline with icon)
/// - Status chip (top-right, filled)
/// - Prominent commessa code
/// - Date/Time range in body
/// - Customer, Responsible, Team avatars
class ActivityCard extends StatelessWidget {
  final Activity activity;
  final VoidCallback? onTap;

  const ActivityCard({
    super.key,
    required this.activity,
    this.onTap,
  });

  // Status color mapping (fk_stato)
  Color _getStatusColor(int? statusId) {
    return switch (statusId) {
      1 => Colors.grey.shade400, // REGISTRATA
      2 => Colors.orange.shade400, // PIANIFICATA
      3 => Colors.blue.shade400, // IN_CORSO
      5 => Colors.green.shade400, // COMPLETATA
      6 => Colors.red.shade400, // ANNULLATA
      _ => Colors.grey.shade400,
    };
  }

  IconData _getStatusIcon(int? statusId) {
    return switch (statusId) {
      1 => PhosphorIcons.notepad(PhosphorIconsStyle.light), // REGISTRATA
      2 => PhosphorIcons.calendar(PhosphorIconsStyle.light), // PIANIFICATA
      3 => PhosphorIcons.arrowsClockwise(PhosphorIconsStyle.light), // IN_CORSO
      5 => PhosphorIcons.checkCircle(PhosphorIconsStyle.light), // COMPLETATA
      6 => PhosphorIcons.xCircle(PhosphorIconsStyle.light), // ANNULLATA
      _ => PhosphorIcons.question(PhosphorIconsStyle.light),
    };
  }

  String _getStatusLabel(BuildContext context, int? statusId) {
    return switch (statusId) {
      1 => context.l10n.activities_statusRegistered,
      2 => context.l10n.activities_statusScheduled,
      3 => context.l10n.activities_statusInProgress,
      5 => context.l10n.activities_statusCompleted,
      6 => context.l10n.activities_statusCancelled,
      _ => '',
    };
  }

  /// Build date TextSpan: "Il: ..." or "Dal: ... al: ..."
  List<InlineSpan>? _buildDateSpans(TextStyle thin, TextStyle bold) {
    final start = activity.planning?.start;
    final end = activity.planning?.end;
    if (start == null) return null;

    final startStr = DateFormat('dd/MM').format(start);
    if (end == null || startStr == DateFormat('dd/MM').format(end)) {
      return [
        TextSpan(text: 'Il: ', style: thin),
        TextSpan(text: startStr, style: bold),
      ];
    }
    final endStr = DateFormat('dd/MM').format(end);
    return [
      TextSpan(text: 'Dal: ', style: thin),
      TextSpan(text: startStr, style: bold),
      TextSpan(text: ' al: ', style: thin),
      TextSpan(text: endStr, style: bold),
    ];
  }

  /// Build time TextSpan: "Alle: ..." or "Dalle: ... alle: ..."
  List<InlineSpan>? _buildTimeSpans(TextStyle thin, TextStyle bold) {
    final start = activity.planning?.start;
    final end = activity.planning?.end;
    if (start == null) return null;

    final startStr = DateFormat('HH:mm').format(start);
    if (end == null) {
      return [
        TextSpan(text: 'Alle: ', style: thin),
        TextSpan(text: startStr, style: bold),
      ];
    }
    final endStr = DateFormat('HH:mm').format(end);
    return [
      TextSpan(text: 'Dalle: ', style: thin),
      TextSpan(text: startStr, style: bold),
      TextSpan(text: ' alle: ', style: thin),
      TextSpan(text: endStr, style: bold),
    ];
  }

  List<String> _getTeamAvatars() {
    return activity.assignees.map((assignee) {
      final employee = assignee.employee;
      if (employee?.avatarUrl != null && employee!.avatarUrl!.isNotEmpty) {
        return employee.avatarUrl!;
      }
      // Return initials for fallback
      final name = employee?.fullName ?? '?';
      if (name.isEmpty) return '?';
      final parts = name.trim().split(' ');
      if (parts.length >= 2) {
        return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
      }
      return name[0].toUpperCase();
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final activityType = activity.type?.description;
    final statusColor = _getStatusColor(activity.status?.id);
    final statusLabel = _getStatusLabel(context, activity.status?.id);
    final statusIcon = _getStatusIcon(activity.status?.id);

    return CardControl(
      statusColor: statusColor,
      onTap: onTap,
      // Top-left: Activity Type (neutral, no icon - data from server)
      topLeftChip: activityType != null && activityType.isNotEmpty
          ? ChipControl.info(label: activityType.toUpperCase())
          : null,
      // Top-right: Status (filled)
      topRightChip: statusLabel.isNotEmpty
          ? ChipControl(
              label: statusLabel,
              icon: statusIcon,
              color: statusColor,
              variant: ChipVariant.info,
              style: ChipStyle.filled,
            )
          : null,
      header: _buildHeader(context),
      sections: [
        const SizedBox(height: 4),
        _buildDateTimeRow(context),
        const SizedBox(height: 4),
        _buildCustomer(context),
        const SizedBox(height: 4),
        _buildResponsible(context),
        const SizedBox(height: 4),
      ],
      footer: _buildTeamAvatars(context),
    );
  }

  Widget _buildHeader(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final job = activity.job;
    final jobCode = job?.formattedCode ?? job?.code;
    final jobDescription = job?.description;

    final ticket = activity.ticket;
    final ticketCode = ticket?.formattedCode ?? ticket?.code;
    final ticketDescription = ticket?.description;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Commessa label

        // Code (prominent)
        if (ticket == null) ...[
          Text(
            context.l10n.activities_job,
            style: tt.labelSmall?.copyWith(
              color: cs.onSurfaceVariant,
              fontWeight: FontWeight.w500,
            ),
          ),
          if (jobCode != null && jobCode.isNotEmpty)
            Text(
              jobCode,
              style: tt.titleMedium?.copyWith(
                fontWeight: FontWeight.w700,
                color: cs.onSurface,
              ),
            ),
          // Description
          if (jobDescription != null && jobDescription.isNotEmpty)
            Text(
              jobDescription,
              style: tt.bodySmall?.copyWith(
                color: cs.onSurfaceVariant,
                height: 1.3,
              ),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
        ] else ...[
          Text(
            context.l10n.activities_ticket,
            style: tt.labelSmall?.copyWith(
              color: cs.onSurfaceVariant,
              fontWeight: FontWeight.w500,
            ),
          ),
          if (ticketCode != null)
            Text(
              ticketCode.toString(),
              style: tt.titleMedium?.copyWith(
                fontWeight: FontWeight.w700,
                color: cs.onSurface,
              ),
            ),
          // Description
          if (ticketDescription != null && ticketDescription.isNotEmpty)
            Text(
              ticketDescription,
              style: tt.bodySmall?.copyWith(
                color: cs.onSurfaceVariant,
                height: 1.3,
              ),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
        ],
      ],
    );
  }

  /// Build date/time section with thin labels and bold values
  Widget _buildDateTimeRow(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final thin = tt.bodyMedium!.copyWith(
      color: cs.onSurfaceVariant,
      fontWeight: FontWeight.w300,
    );
    final bold = tt.bodyMedium!.copyWith(
      color: cs.onSurface,
      fontWeight: FontWeight.w600,
    );

    final dateSpans = _buildDateSpans(thin, bold);
    final timeSpans = _buildTimeSpans(thin, bold);

    if (dateSpans == null && timeSpans == null) {
      return const SizedBox.shrink();
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (dateSpans != null) Text.rich(TextSpan(children: dateSpans)),
        if (timeSpans != null) Text.rich(TextSpan(children: timeSpans)),
      ],
    );
  }

  Widget _buildCustomer(BuildContext context) {
    final job = activity.job;
    final ticket = activity.ticket;
    final customerName =
        ticket != null ? ticket.customer?.name : job?.customer?.name;
    // Hide if null, empty, or N/A variants
    if (customerName == null ||
        customerName.isEmpty ||
        customerName.toUpperCase() == 'N/A' ||
        customerName.toUpperCase() == 'N/D') {
      return const SizedBox.shrink();
    }

    return CardLabelValue(
      label: context.l10n.activities_client,
      value: customerName,
    );
  }

  Widget _buildResponsible(BuildContext context) {
    final ticket = activity.ticket;

    final responsibleName =
        ticket != null ? ticket.user?.name : activity.responsible?.fullName;
    if (responsibleName == null || responsibleName.isEmpty) {
      return const SizedBox.shrink();
    }

    return CardLabelValue(
      label: context.l10n.activities_responsible,
      value: responsibleName,
    );
  }

  Widget _buildTeamAvatars(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final teamAvatars = _getTeamAvatars();
    if (teamAvatars.isEmpty) {
      return const SizedBox.shrink();
    }

    return Row(
      children: [
        Text(
          context.l10n.activities_team,
          style: tt.labelSmall?.copyWith(
            color: cs.onSurfaceVariant,
            fontWeight: FontWeight.w500,
          ),
        ),
        const SizedBox(width: 8),
        AvatarGroupControl(
          avatarUrls: teamAvatars,
          maxVisible: 4,
          avatarSize: 36,
          overlapFactor: 0.3,
        ),
      ],
    );
  }
}

