import 'package:flutter/material.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/controls/custom_control.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/file_control.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/text_control.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/permission_colors.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/extensions/permission_localization.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

/// Card for personal permission requests - displays upload certificate option for illness
class PermissionRequestCard extends StatefulWidget {
  final Permission permission;
  final bool certificateUploaded;
  final DateTime? requestDate;

  /// Callback for certificate upload (async)
  final Future<bool> Function({
    required int permissionId,
    required String fileName,
    required String base64,
  })? onUploadCertificate;

  const PermissionRequestCard({
    super.key,
    required this.permission,
    this.certificateUploaded = false,
    this.requestDate,
    this.onUploadCertificate,
  });

  @override
  State<PermissionRequestCard> createState() => _PermissionRequestCardState();
}

class _PermissionRequestCardState extends State<PermissionRequestCard> {
  bool _isExpanded = false;
  late final TextEditingController _notesCtrl;

  // State for attachments and certificate sending
  final List<FileAttachment> _files = <FileAttachment>[];
  bool _sending = false;

  void _toggleExpansion() => setState(() => _isExpanded = !_isExpanded);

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

  IconData _getIcon(PermissionType tipo) {
    switch (tipo) {
      case PermissionType.illness:
        return PhosphorIcons.maskSad(PhosphorIconsStyle.light);
      case PermissionType.vacation:
        return PhosphorIcons.calendar(PhosphorIconsStyle.light);
      case PermissionType.hourlyLeave:
      case PermissionType.leave:
        return PhosphorIcons.clock(PhosphorIconsStyle.light);
      case PermissionType.other:
        return PhosphorIcons.plusCircle(PhosphorIconsStyle.light);
    }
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

  DateTime get _requestInstant =>
      widget.requestDate ??
      widget.permission.activityStartDate ??
      widget.permission.createdAt;

  DateTime get _deadlineMidnight {
    final d = _requestInstant;
    return DateTime(d.year, d.month, d.day, 23, 59, 59, 999);
  }

  Duration get _timeLeft => _deadlineMidnight.difference(DateTime.now());

  String _timeLeftText() {
    final left = _timeLeft;
    if (left.isNegative) return context.l10n.permissions_cardTimeExpired;
    final hours = left.inHours;
    final minutes = left.inMinutes.remainder(60);
    if (hours <= 0) {
      return context.l10n.permissions_cardUploadWithinMinutes(minutes);
    }
    return context.l10n.permissions_cardUploadWithinHours(hours, minutes);
  }

  bool get _canExpandForIllness {
    final alreadySent =
        widget.permission.hasAttachments || widget.certificateUploaded;
    return widget.permission.type == PermissionType.illness && !alreadySent;
  }

  Future<void> _onSend() async {
    if (_files.isEmpty ||
        _timeLeft.isNegative ||
        widget.onUploadCertificate == null) {
      return;
    }

    setState(() => _sending = true);
    try {
      final success = await widget.onUploadCertificate!(
        permissionId: widget.permission.id,
        fileName: _files.first.name,
        base64: _files.first.base64OrCompute!,
      );

      if (!mounted) return;

      if (success) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(context.l10n.permissions_cardCertificateSent)),
        );
        setState(() {
          _isExpanded = false;
        });
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(context.l10n.permissions_cardSendError)),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
              content: Text(
                  context.l10n.permissions_cardSendErrorDetail(e.toString()))),
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final l10n = context.l10n;

    final tipoDesc = widget.permission.localizedType(context);
    final statoDesc = widget.permission.localizedStatus(context);
    final statusColor =
        PermissionProperties.getColorForStatus(widget.permission.status);
    final iconData = _getIcon(widget.permission.type);
    final iconColor =
        PermissionProperties.getColorForType(widget.permission.type);
    final hasNotes = widget.permission.description?.trim().isNotEmpty ?? false;
    final pillText = widget.permission.isApproved
        ? l10n.permissions_cardApproved
        : statoDesc;
    final isIllnessExpandable = _canExpandForIllness;

    Widget? expandedChild;
    VoidCallback? onTap;

    if (isIllnessExpandable) {
      onTap = _toggleExpansion;
      expandedChild = Padding(
        padding: const EdgeInsets.only(top: 8.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            FileControl(
              label: l10n.permissions_cardAttachFile,
              icon: PhosphorIcons.paperclip(PhosphorIconsStyle.light),
              color: cs.primary,
              files: _files,
              allowMultiple: false,
              encodeToBase64: true,
              onChanged: (list) => setState(() {
                _files
                  ..clear()
                  ..addAll(list.isEmpty ? const [] : [list.first]);
              }),
            ),
            const SizedBox(height: 12),
            Text(
              _timeLeftText(),
              style: tt.bodySmall?.copyWith(
                color: cs.onSurfaceVariant,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 12),
            ControlButton(
              label: l10n.permissions_cardSend,
              onPressed: (_files.isNotEmpty && !_sending) ? _onSend : null,
              isLoading: _sending,
            ),
          ],
        ),
      );
    } else if (hasNotes) {
      onTap = _toggleExpansion;
      expandedChild = Padding(
        padding: const EdgeInsets.only(top: 8.0),
        child: TextControl(
          label: l10n.permissions_cardJustification,
          controller: _notesCtrl,
          isTextarea: true,
          minLines: 4,
          placeholder: l10n.permissions_cardNoJustification,
          readOnly: true,
        ),
      );
    }

    final core = CustomControl(
      label: tipoDesc,
      subtitle: _buildSubtitle(),
      icon: iconData,
      color: iconColor,
      pillText: pillText,
      pillColor: statusColor,
      isEnabled: true, // Always enabled as per user request
      isExpanded: expandedChild != null ? _isExpanded : false,
      onTap: expandedChild != null ? onTap : null,
      child: expandedChild ?? const SizedBox.shrink(),
    );

    if (isIllnessExpandable) {
      return Container(
        decoration: BoxDecoration(
          border: Border.all(color: cs.error, width: 1.5),
          borderRadius: BorderRadius.circular(14),
        ),
        clipBehavior: Clip.antiAlias,
        child: core,
      );
    }

    return core;
  }
}

