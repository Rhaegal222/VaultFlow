// lib/features/debug/presentation/widgets/log_list_summary.dart

import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class LogListSummary extends StatelessWidget {
  final int displayedCount;
  final int? totalCount;

  const LogListSummary({
    super.key,
    required this.displayedCount,
    this.totalCount,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    String text;
    if (totalCount != null) {
      text = context.l10n.debug_logs_listSummary(displayedCount, totalCount!);
    } else {
      text = context.l10n.debug_workerLogsCount(displayedCount);
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: cs.surfaceContainerHighest.withValues(alpha: 0.5),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            PhosphorIcons.listBullets(PhosphorIconsStyle.light),
            size: 16,
            color: cs.onSurfaceVariant,
          ),
          const SizedBox(width: 8),
          Text(
            text,
            style: tt.bodySmall?.copyWith(
              color: cs.onSurfaceVariant,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}

