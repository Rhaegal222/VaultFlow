// lib/core/ui/controls/display/status_badge_control.dart

import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';

/// Defines the visual style of the status badge
enum BadgeVariant {
  /// Small colored dot with text
  dot,

  /// Filled background with contrasting text
  filled,

  /// Outlined border with colored text
  outline,
}

/// Displays a small, colored status badge for tasks and projects.
///
/// Automatically maps common status keywords to appropriate colors,
/// or accepts a [customColor] override. Supports three visual variants:
/// dot, filled, and outline.
///
/// Example:
/// ```
/// StatusBadgeControl(
///   status: 'High Priority',
///   variant: BadgeVariant.filled,
/// )
///
/// StatusBadgeControl(
///   status: 'In Progress',
///   variant: BadgeVariant.dot,
/// )
///
/// StatusBadgeControl(
///   status: 'Custom Status',
///   variant: BadgeVariant.outline,
///   customColor: Colors.purple,
/// )
/// ```
class StatusBadgeControl extends UiControl {
  /// The status text to display
  final String status;

  /// The visual style of the badge
  final BadgeVariant variant;

  /// Optional custom color override. If null, color is determined automatically
  /// based on status text keywords
  final Color? customColor;

  /// Maximum width constraint for the badge
  final double maxWidth;

  /// Whether to show uppercase text
  final bool uppercase;

  const StatusBadgeControl({
    super.key,
    required this.status,
    required this.variant,
    this.customColor,
    this.maxWidth = 120,
    this.uppercase = true,
    super.isEnabled = true,
    super.wrapWithDecorator = false,
  });

  /// Maps status keywords to colors based on common patterns
  Color _getStatusColor(ColorScheme cs) {
    if (customColor != null) return customColor!;

    final statusLower = status.toLowerCase();

    // Priority levels
    if (_containsAny(
        statusLower, ['high', 'alta', 'urgent', 'critical', 'critico'])) {
      return cs.error;
    }
    if (_containsAny(
        statusLower, ['medium', 'media', 'moderate', 'moderato'])) {
      return cs.tertiary;
    }
    if (_containsAny(statusLower, ['low', 'bassa', 'minor', 'minore'])) {
      return cs.secondary;
    }

    // Task status
    if (_containsAny(
        statusLower, ['to do', 'todo', 'da fare', 'pending', 'backlog'])) {
      return cs.surfaceContainerHighest;
    }
    if (_containsAny(statusLower,
        ['in progress', 'ongoing', 'in corso', 'active', 'attivo'])) {
      return cs.secondary;
    }
    if (_containsAny(statusLower,
        ['completed', 'done', 'completato', 'fatto', 'finished'])) {
      return cs.primary;
    }
    if (_containsAny(
        statusLower, ['blocked', 'bloccato', 'on hold', 'paused'])) {
      return cs.error;
    }
    if (_containsAny(statusLower, ['review', 'revisione', 'testing', 'test'])) {
      return cs.tertiary;
    }

    // Default fallback
    return cs.primary;
  }

  /// Helper method to check if a string contains any of the provided keywords
  bool _containsAny(String text, List<String> keywords) {
    return keywords.any((keyword) => text.contains(keyword));
  }

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final statusColor = _getStatusColor(cs);

    if (!isEnabled) {
      final disabledColor = cs.onSurface.withValues(alpha: 0.38);
      return _buildBadgeContent(cs, disabledColor);
    }

    return _buildBadgeContent(cs, statusColor);
  }

  Widget _buildBadgeContent(ColorScheme cs, Color statusColor) {
    switch (variant) {
      case BadgeVariant.dot:
        return _buildDotVariant(statusColor);
      case BadgeVariant.filled:
        return _buildFilledVariant(cs, statusColor);
      case BadgeVariant.outline:
        return _buildOutlineVariant(statusColor);
    }
  }

  Widget _buildDotVariant(Color statusColor) {
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: LayoutConstants.spacing8,
        vertical: LayoutConstants.spacing4,
      ),
      constraints: BoxConstraints(maxWidth: maxWidth),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 8,
            height: 8,
            decoration: BoxDecoration(
              color: statusColor,
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: LayoutConstants.spacing6),
          Flexible(
            child: Text(
              uppercase ? status.toUpperCase() : status,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: statusColor,
                height: 1.2,
                letterSpacing: uppercase ? 0.5 : 0,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilledVariant(ColorScheme cs, Color statusColor) {
    final textColor = _getContrastColor(statusColor);

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: LayoutConstants.spacing12,
        vertical: LayoutConstants.spacing4,
      ),
      constraints: BoxConstraints(maxWidth: maxWidth),
      decoration: BoxDecoration(
        color: statusColor,
        borderRadius: BorderRadius.circular(LayoutConstants.radius8),
      ),
      child: Text(
        uppercase ? status.toUpperCase() : status,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w600,
          color: textColor,
          height: 1.2,
          letterSpacing: uppercase ? 0.5 : 0,
        ),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        textAlign: TextAlign.center,
      ),
    );
  }

  Widget _buildOutlineVariant(Color statusColor) {
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: LayoutConstants.spacing8,
        vertical: LayoutConstants.spacing4,
      ),
      constraints: BoxConstraints(maxWidth: maxWidth),
      decoration: BoxDecoration(
        border: Border.all(
          color: statusColor,
          width: 1.5,
        ),
        borderRadius: BorderRadius.circular(LayoutConstants.radius8),
      ),
      child: Text(
        uppercase ? status.toUpperCase() : status,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w600,
          color: statusColor,
          height: 1.2,
          letterSpacing: uppercase ? 0.5 : 0,
        ),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        textAlign: TextAlign.center,
      ),
    );
  }

  /// Determines appropriate text color based on background luminance
  Color _getContrastColor(Color background) {
    final luminance = background.computeLuminance();
    // WCAG AA standard: use white text if luminance > 0.5
    return luminance > 0.5 ? Colors.black87 : Colors.white;
  }
}

