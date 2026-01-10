import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';

/// A card widget representing a task or activity.
///
/// Displays priority, title, description, due date, assignees, and progress.
class TaskCardControl extends StatelessWidget {
  final String title;
  final String? subtitle;
  final String description;
  final String? statusLabel;
  final Color? statusColor;
  final String? dateLabel;
  final List<String> assigneeAvatarUrls;
  final double? progress;
  final String? progressLabel;
  final List<Widget>? footerWidgets;
  final VoidCallback? onTap;

  const TaskCardControl({
    super.key,
    required this.title,
    this.subtitle,
    required this.description,
    this.statusLabel,
    this.statusColor,
    this.dateLabel,
    this.assigneeAvatarUrls = const [],
    this.progress,
    this.progressLabel,
    this.footerWidgets,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: cs.surface,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: cs.outlineVariant),
          boxShadow: [
            BoxShadow(
              color: cs.shadow.withValues(alpha: 0.05),
              blurRadius: 10,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (subtitle != null)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 4),
                          child: Text(
                            subtitle!,
                            style: tt.labelSmall?.copyWith(
                              color: cs.primary,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      Text(
                        title,
                        style: tt.titleMedium?.copyWith(
                          fontWeight: FontWeight.w600,
                          color: cs.onSurface,
                        ),
                      ),
                    ],
                  ),
                ),
                if (statusLabel != null) ...[
                  const SizedBox(width: 8),
                  StatusBadgeControl(
                    status: statusLabel!,
                    variant: BadgeVariant.filled,
                    customColor: statusColor,
                  ),
                ],
              ],
            ),
            if (description.isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(
                description,
                style: tt.bodyMedium?.copyWith(
                  color: cs.onSurfaceVariant,
                ),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
            ],
            const SizedBox(height: 16),
            Row(
              children: [
                if (dateLabel != null) ...[
                  Icon(
                    PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                    size: 16,
                    color: cs.onSurfaceVariant,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    dateLabel!,
                    style: tt.labelMedium?.copyWith(
                      color: cs.onSurfaceVariant,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
                const Spacer(),
                if (assigneeAvatarUrls.isNotEmpty)
                  AvatarGroupControl(
                    avatarUrls: assigneeAvatarUrls,
                    maxVisible: 3,
                    avatarSize: 24,
                  ),
              ],
            ),
            if (footerWidgets != null && footerWidgets!.isNotEmpty) ...[
              const SizedBox(height: 12),
              ...footerWidgets!,
            ],
            if (progress != null) ...[
              const SizedBox(height: 12),
              LinearProgressIndicator(
                value: progress,
                backgroundColor: cs.surfaceContainerHighest,
                color: cs.primary,
                borderRadius: BorderRadius.circular(4),
                minHeight: 6,
              ),
              if (progressLabel != null) ...[
                const SizedBox(height: 4),
                Align(
                  alignment: Alignment.centerRight,
                  child: Text(
                    progressLabel!,
                    style: tt.labelSmall?.copyWith(
                      color: cs.primary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ],
          ],
        ),
      ),
    );
  }
}

