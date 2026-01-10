import 'package:flutter/material.dart';

import 'package:intl/intl.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';
import 'package:vaultflow_app/features/support/presentation/widgets/device_info_sheet.dart';

/// IssueDetailsSheet - Detail view for issue
class IssueDetailsSheet extends StatelessWidget {
  final Issue issue;
  final VoidCallback? onBack;

  const IssueDetailsSheet({
    super.key,
    required this.issue,
    this.onBack,
  });

  static Future<void> show(
    BuildContext context,
    Issue issue, {
    VoidCallback? onBack,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (context) => IssueDetailsSheet(
        issue: issue,
        onBack: onBack,
      ),
    );
  }

  Color _getStatusColor(IssueStatus status) {
    return switch (status) {
      IssueStatus.open => FeatureColors.getColorFor('blue', 1),
      IssueStatus.inProgress => FeatureColors.getColorFor('orange', 1),
      IssueStatus.resolved => FeatureColors.getColorFor('green', 1),
      IssueStatus.closed => Colors.grey.shade400,
    };
  }

  IconData _getStatusIcon(IssueStatus status) {
    return switch (status) {
      IssueStatus.open => PhosphorIcons.circleNotch(PhosphorIconsStyle.light),
      IssueStatus.inProgress =>
        PhosphorIcons.arrowsClockwise(PhosphorIconsStyle.light),
      IssueStatus.resolved =>
        PhosphorIcons.checkCircle(PhosphorIconsStyle.light),
      IssueStatus.closed => PhosphorIcons.xCircle(PhosphorIconsStyle.light),
    };
  }

  IconData _getCategoryIcon(IssueCategory category) {
    return switch (category) {
      IssueCategory.timestampProblem =>
        PhosphorIcons.clock(PhosphorIconsStyle.light),
      IssueCategory.bug => PhosphorIcons.bug(PhosphorIconsStyle.light),
      IssueCategory.suggestion =>
        PhosphorIcons.lightbulb(PhosphorIconsStyle.light),
      IssueCategory.other => PhosphorIcons.dotsThree(PhosphorIconsStyle.light),
    };
  }

  Color _getCategoryColor(IssueCategory category) {
    return switch (category) {
      IssueCategory.timestampProblem => FeatureColors.getColorFor('orange', 1),
      IssueCategory.bug => FeatureColors.getColorFor('red', 1),
      IssueCategory.suggestion => FeatureColors.getColorFor('blue', 1),
      IssueCategory.other => Colors.grey.shade400,
    };
  }

  String _getStatusLabel(BuildContext context, IssueStatus status) {
    return switch (status) {
      IssueStatus.open => context.l10n.support_statusOpen,
      IssueStatus.inProgress => context.l10n.support_statusInProgress,
      IssueStatus.resolved => context.l10n.support_statusResolved,
      IssueStatus.closed => context.l10n.support_statusClosed,
    };
  }

  String _getCategoryLabel(BuildContext context, IssueCategory category) {
    return switch (category) {
      IssueCategory.timestampProblem => context.l10n.support_categoryTimestamp,
      IssueCategory.bug => context.l10n.support_categoryBug,
      IssueCategory.suggestion => context.l10n.support_categorySuggestion,
      IssueCategory.other => context.l10n.support_categoryOther,
    };
  }

  String _formatDateTime(DateTime? timestamp) {
    if (timestamp == null) return '-';
    return DateFormat('dd/MM/yyyy HH:mm').format(timestamp);
  }

  String _getDeviceInfoLabel(Map<String, dynamic> info) {
    final model = info['model'];
    final manufacturer = info['manufacturer'];
    if (model != null && manufacturer != null) {
      return '$manufacturer $model'.toUpperCase();
    }
    if (model != null) return '$model'.toUpperCase();
    return 'DEVICE';
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return SheetScaffold(
      title: context.l10n.support_detailTitle,
      onBack: onBack,
      children: [
        _buildBadgeSelector(
          context,
          label: context.l10n.support_detailStatus,
          value: _getStatusLabel(context, issue.status),
          icon: _getStatusIcon(issue.status),
          color: _getStatusColor(issue.status),
          onTap: () {},
        ),
        _buildBadgeSelector(
          context,
          label: context.l10n.support_detailCategory,
          value: _getCategoryLabel(context, issue.category),
          icon: _getCategoryIcon(issue.category),
          color: _getCategoryColor(issue.category),
          onTap: () {},
        ),
        StandardSelector(
          label: context.l10n.support_detailDescription,
          value: issue.title,
          subtitle: issue.description,
          icon: PhosphorIcons.textAlignLeft(PhosphorIconsStyle.light),
          isSelected: false,
          onTap: () {},
        ),
        StandardSelector(
          label: context.l10n.support_detailUser,
          value: issue.userName ??
              context.l10n.support_detailUserFallback(issue.userId ?? 0),
          icon: PhosphorIcons.user(PhosphorIconsStyle.light),
          isSelected: false,
          onTap: () {},
        ),
        StandardSelector(
          label: context.l10n.support_detailDate,
          value: _formatDateTime(issue.createdAt),
          icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
          isSelected: false,
          onTap: () {},
        ),
        if (issue.deviceInfo != null && issue.deviceInfo!.isNotEmpty) ...[
          StandardSelector(
            label: context.l10n.support_detailDeviceInfo,
            value: _getDeviceInfoLabel(issue.deviceInfo!),
            icon: PhosphorIcons.deviceMobile(PhosphorIconsStyle.light),
            isSelected: false,
            trailing: Icon(
              PhosphorIcons.caretRight(PhosphorIconsStyle.light),
              size: 18,
              color: cs.onSurfaceVariant,
            ),
            onTap: () {
              final capturedIssue = issue;
              final capturedOnBack = onBack;

              SheetScaffold.replaceSheet(
                context: context,
                showNext: (safeContext) {
                  DeviceInfoSheet.show(
                    safeContext,
                    deviceInfo: capturedIssue.deviceInfo!,
                    onBack: () => IssueDetailsSheet.show(
                      safeContext,
                      capturedIssue,
                      onBack: capturedOnBack,
                    ),
                  );
                },
              );
            },
          ),
        ]
      ],
    );
  }

  Widget _buildBadgeSelector(
    BuildContext context, {
    required String label,
    required String value,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
  }) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: BorderedBox(
        label: label,
        labelIcon: icon,
        labelIconColor: color,
        borderColor: color,
        backgroundColor: color.withValues(alpha: 0.15),
        borderWidth: 2,
        isHighlighted: true,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        hasContent: true,
        child: Text(
          value,
          style: theme.textTheme.titleMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: cs.onSurface,
            fontSize: 16,
          ),
        ),
      ),
    );
  }
}

