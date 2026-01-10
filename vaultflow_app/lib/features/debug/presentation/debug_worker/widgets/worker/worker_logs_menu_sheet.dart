import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/control_sheet.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class WorkerLogsMenuSheet {
  const WorkerLogsMenuSheet._();

  static Future<void> show({
    required BuildContext context,
    required VoidCallback onClearLogs,
    required VoidCallback onCopyLogs,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetCtx) {
        return _MenuContent(
          onClearLogs: onClearLogs,
          onCopyLogs: onCopyLogs,
        );
      },
    );
  }
}

class _MenuContent extends StatelessWidget {
  final VoidCallback onClearLogs;
  final VoidCallback onCopyLogs;

  const _MenuContent({
    required this.onClearLogs,
    required this.onCopyLogs,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return SheetScaffold(
      title: context.l10n.debug_workerLogsMenuTitle,
      actionLabel: context.l10n.common_cancel,
      actionIcon: PhosphorIcons.x(PhosphorIconsStyle.light),
      onAction: () => Navigator.pop(context),
      children: [
        StandardSelector(
          label: context.l10n.debug_copyLogs,
          icon: PhosphorIcons.copy(PhosphorIconsStyle.light),
          color: cs.primary,
          isSelected: false,
          onTap: () {
            Navigator.pop(context);
            onCopyLogs();
          },
        ),
        StandardSelector(
          label: context.l10n.debug_clearLogs,
          icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
          color: cs.error,
          isSelected: false,
          onTap: () {
            Navigator.pop(context);
            onClearLogs();
          },
        ),
      ],
    );
  }
}

