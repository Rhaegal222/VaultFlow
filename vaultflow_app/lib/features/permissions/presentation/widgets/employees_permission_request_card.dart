import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/base_tile_control.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/swipe_control.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/permission_colors.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/extensions/permission_localization.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class EmployeesPermissionRequestCard extends StatefulWidget {
  final String name;
  final Permission permission;
  final VoidCallback? onApprove;
  final VoidCallback? onReject;
  final VoidCallback? onTap;
  final VoidCallback? onLongPress;
  final bool disableActions;

  const EmployeesPermissionRequestCard({
    super.key,
    required this.name,
    required this.permission,
    this.onApprove,
    this.onReject,
    this.onTap,
    this.onLongPress,
    this.disableActions = false,
  });

  @override
  State<EmployeesPermissionRequestCard> createState() =>
      _EmployeesPermissionRequestCardState();
}

class _EmployeesPermissionRequestCardState
    extends State<EmployeesPermissionRequestCard> {
  late final TextEditingController _notesCtrl;

  @override
  void initState() {
    super.initState();
    _notesCtrl =
        TextEditingController(text: widget.permission.description ?? '');
  }

  @override
  void dispose() {
    _notesCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.permission;
    final statoDesc = p.localizedStatus(context);
    final endDate = p.activityEndDate ?? DateTime.now();
    final statusColor = PermissionProperties.getColorForStatus(p.status);
    final iconData = PermissionProperties.getIconForType(p.type);
    final iconColor = PermissionProperties.getColorForType(p.type);
    final isPast = endDate.isBefore(DateTime.now());

    final pillText =
        p.isApproved ? context.l10n.permissions_cardApproved : statoDesc;

    final content = BaseTileControl(
      label: widget.name,
      subtitle: _buildSubtitle(),
      icon: iconData,
      color: iconColor,
      pillText: pillText,
      pillColor: statusColor,
      isEnabled: !isPast,
      onTap: widget.onTap,
      onLongPress: widget.onLongPress,
    );

    return SwipeControl(
      onSwipeRight: (!widget.disableActions &&
              widget.onApprove != null &&
              widget.permission.isPending)
          ? SwipeAction(
              icon: Icons.check_rounded,
              label: context.l10n.permissions_swipeApprove,
              color: Colors.green,
              onTriggered: () async => widget.onApprove!.call(),
            )
          : null,
      onSwipeLeft: (!widget.disableActions &&
              widget.onReject != null &&
              widget.permission.isPending)
          ? SwipeAction(
              icon: Icons.close_rounded,
              label: context.l10n.permissions_swipeReject,
              color: Colors.red,
              onTriggered: () async => widget.onReject!.call(),
            )
          : null,
      label: _rangeText(p),
      icon: iconData,
      color: iconColor,
      child: content,
    );
  }

  String _rangeText(Permission p) {
    final s = p.activityStartDate ?? p.createdAt;
    final e = p.activityEndDate ?? p.createdAt;
    return '${_two(s.day)}/${_two(s.month)}/${s.year} ${_two(s.hour)}:${_two(s.minute)}'
        ' → ${_two(e.day)}/${_two(e.month)}/${e.year} ${_two(e.hour)}:${_two(e.minute)}';
  }

  String _formatRange(DateTime start, DateTime end) {
    final sameDay = start.year == end.year &&
        start.month == end.month &&
        start.day == end.day;

    final isFullDayHours = start.hour == 0 &&
        start.minute == 0 &&
        end.hour == 23 &&
        end.minute == 59;

    final dateFmt = DateFormat('dd/MM/yyyy');
    final timeFmt = DateFormat('HH:mm');
    final d1 = dateFmt.format(start);
    final d2 = dateFmt.format(end);

    if (sameDay) {
      if (isFullDayHours) return 'Il $d1';
      final t1 = timeFmt.format(start);
      final t2 = timeFmt.format(end);
      return t1 == t2 ? 'Il $d1' : 'Il $d1, dalle: $t1 alle: $t2';
    } else {
      return 'Dal: $d1 al: $d2';
    }
  }

  String _buildSubtitle() {
    final startDate =
        widget.permission.activityStartDate ?? widget.permission.createdAt;
    final endDate =
        widget.permission.activityEndDate ?? widget.permission.createdAt;
    return _formatRange(startDate, endDate);
  }

  String _two(int v) => v.toString().padLeft(2, '0');
}

