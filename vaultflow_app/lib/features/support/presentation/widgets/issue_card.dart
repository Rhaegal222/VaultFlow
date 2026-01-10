import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/layouts/card_control.dart';
import 'package:vaultflow_app/common/widgets/controls/chips/chips.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';
import 'package:vaultflow_app/features/support/presentation/widgets/issue_category_sheet.dart';
import 'package:vaultflow_app/features/support/presentation/widgets/issue_details_sheet.dart';

/// IssueCard - SUPPORT_UI_PROTOCOL_V1
///
/// Compact card design showing issue summary with:
/// - Status strip on left edge
/// - Category chip with icon (top-right, outlined)
/// - Status badge with icon (header, outlined)
/// - Title + Description
/// - Date/Time with thin labels in body
/// - User info
class IssueCard extends StatelessWidget {
  final Issue issue;
  final VoidCallback? onTap;

  const IssueCard({
    super.key,
    required this.issue,
    this.onTap,
  });

  // Status color mapping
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

  String _getStatusLabel(BuildContext context, IssueStatus status) {
    return switch (status) {
      IssueStatus.open => context.l10n.support_statusOpen,
      IssueStatus.inProgress => context.l10n.support_statusInProgress,
      IssueStatus.resolved => context.l10n.support_statusResolved,
      IssueStatus.closed => context.l10n.support_statusClosed,
    };
  }

  /// Build date/time TextSpan: "Il: dd/MM alle: HH:mm"
  List<InlineSpan>? _buildDateTimeSpans(TextStyle thin, TextStyle bold) {
    final timestamp = issue.createdAt;
    if (timestamp == null) return null;

    final dateStr = DateFormat('dd/MM').format(timestamp);
    final timeStr = DateFormat('HH:mm').format(timestamp);

    return [
      TextSpan(text: 'Il: ', style: thin),
      TextSpan(text: dateStr, style: bold),
      TextSpan(text: ' alle: ', style: thin),
      TextSpan(text: timeStr, style: bold),
    ];
  }

  void _showDetailsSheet(BuildContext context) {
    IssueDetailsSheet.show(context, issue);
  }

  @override
  Widget build(BuildContext context) {
    final statusColor = _getStatusColor(issue.status);
    final categoryLabel = IssueCategorySheet.labelOf(context, issue.category);
    final categoryIcon = IssueCategorySheet.iconOf(issue.category);
    final categoryColor = IssueCategorySheet.colorOf(issue.category);

    final statusLabel = _getStatusLabel(context, issue.status);
    final statusIcon = _getStatusIcon(issue.status);

    return CardControl(
      statusColor: statusColor,
      onTap: () => _showDetailsSheet(context),
      // Top-left: Status (outlined with icon)
      topLeftChip: ChipControl(
        label: statusLabel.toUpperCase(),
        icon: statusIcon,
        color: statusColor,
        variant: ChipVariant.info,
        style: ChipStyle.outline,
      ),
      // Top-right: Category (outlined with icon)
      topRightChip: ChipControl(
        label: categoryLabel,
        icon: categoryIcon,
        color: categoryColor,
        variant: ChipVariant.info,
        style: ChipStyle.outline,
      ),
      header: _buildHeader(context),
      sections: [
        const SizedBox(height: 4),
        // Date/Time with thin labels
        _buildDateTimeRow(context),
        const SizedBox(height: 4),
        // User
        if (issue.userName != null || issue.userId != null)
          CardLabelValue(
            label: context.l10n.support_detailUser,
            value: issue.userName ??
                context.l10n.support_detailUserFallback(issue.userId ?? 0),
          ),
      ],
      showChevron: true,
    );
  }

  Widget _buildHeader(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Title
        Text(
          issue.title,
          style: tt.titleMedium?.copyWith(
            fontWeight: FontWeight.w700,
            color: cs.onSurface,
          ),
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
        ),
        // Description
        if (issue.description.isNotEmpty)
          Text(
            issue.description,
            style: tt.bodySmall?.copyWith(
              color: cs.onSurfaceVariant,
              height: 1.3,
            ),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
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

    final dateTimeSpans = _buildDateTimeSpans(thin, bold);

    if (dateTimeSpans == null) {
      return const SizedBox.shrink();
    }

    return Text.rich(TextSpan(children: dateTimeSpans));
  }
}

