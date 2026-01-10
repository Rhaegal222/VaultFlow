import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/extensions/permission_localization.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/permission_colors.dart';

class EmployeesPermissionDetailSheet extends StatelessWidget {
  final Permission permission;
  final VoidCallback? onApprove;
  final VoidCallback? onReject;

  const EmployeesPermissionDetailSheet({
    super.key,
    required this.permission,
    this.onApprove,
    this.onReject,
  });

  /// Metodo statico per mostrare la sheet seguendo il pattern del progetto
  static Future<void> show(
    BuildContext context, {
    required Permission permission,
    VoidCallback? onApprove,
    VoidCallback? onReject,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (context) => EmployeesPermissionDetailSheet(
        permission: permission,
        onApprove: onApprove,
        onReject: onReject,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final p = permission;

    final statusColor = PermissionProperties.getColorForStatus(p.status);
    final iconData = PermissionProperties.getIconForType(p.type);
    final iconColor = PermissionProperties.getColorForType(p.type);

    return SheetScaffold(
      title: context.l10n.permissions_detailTitle,
      // SheetScaffold aggiunge automaticamente il grabber, il titolo e l'azione di chiusura
      children: [
        // 1. Header: Info utente e stato
        _buildUserHeader(context, p, statusColor),

        // 2. Sezione Info: Tipo, Date e Orari
        ControlSection.children(
          title: context.l10n.permissions_infoSection,
          sectionPadding: EdgeInsets.zero,
          children: [
            StandardSelector(
              label: context.l10n.permissions_typeLabel.replaceAll(':', ''),
              value: p.localizedType(context),
              icon: iconData,
              color: iconColor,
              isSelected: false,
              onTap: () {},
            ),
            ControlRow(
              children: [
                StandardSelector(
                  label: context.l10n.permissions_startDate,
                  value: _formatDate(p.activityStartDate ?? p.createdAt),
                  icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
                StandardSelector(
                  label: context.l10n.permissions_endDate,
                  value: _formatDate(p.activityEndDate ?? p.createdAt),
                  icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
              ],
            ),
            ControlRow(
              children: [
                StandardSelector(
                  label: context.l10n.permissions_startTime,
                  value: _formatTime(p.activityStartDate ?? p.createdAt),
                  icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
                StandardSelector(
                  label: context.l10n.permissions_endTime,
                  value: _formatTime(p.activityEndDate ?? p.createdAt),
                  icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
              ],
            ),
          ],
        ),

        // 3. Sezione Note (se presenti)
        if (p.description != null && p.description!.trim().isNotEmpty)
          ControlSection.children(
            title: context.l10n.permissions_noteLabel.replaceAll(':', ''),
            sectionPadding: EdgeInsets.zero,
            children: [
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: cs.surfaceContainerHigh,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: cs.outlineVariant),
                ),
                child: Text(
                  p.description!,
                  style:
                      theme.textTheme.bodyMedium?.copyWith(color: cs.onSurface),
                ),
              ),
            ],
          ),

        // 5. Azioni (solo se in attesa)
        // Inserite come ultimo figlio della ListView di SheetScaffold
        if (p.isPending) ...[
          ControlRow(
            children: [
              ControlButton(
                label: context.l10n.permissions_rejectAction,
                variant: ButtonVariant.filled,
                isDestructive: true,
                onPressed: () {
                  Navigator.pop(context);
                  onReject?.call();
                },
              ),
              ControlButton(
                label: context.l10n.permissions_approveAction,
                variant: ButtonVariant.filled,
                onPressed: () {
                  Navigator.pop(context);
                  onApprove?.call();
                },
              ),
            ],
          ),
        ],
      ],
    );
  }

  Widget _buildUserHeader(
      BuildContext context, Permission p, Color statusColor) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Row(
      children: [
        Container(
          width: 44,
          height: 44,
          decoration: BoxDecoration(
            color: cs.primaryContainer.withValues(alpha: 0.4),
            shape: BoxShape.circle,
          ),
          alignment: Alignment.center,
          child: Text(
            (p.userName ?? 'U').substring(0, 1).toUpperCase(),
            style: TextStyle(
              color: cs.onPrimaryContainer,
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                p.userName?.toUpperCase() ?? context.l10n.permissions_thisUser,
                style: theme.textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.bold,
                ),
              ),
              Text(
                p.localizedStatus(context),
                style: theme.textTheme.labelMedium?.copyWith(
                  color: statusColor,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  String _formatDate(DateTime date) => DateFormat('dd/MM/yyyy').format(date);
  String _formatTime(DateTime date) => DateFormat('HH:mm').format(date);
}

