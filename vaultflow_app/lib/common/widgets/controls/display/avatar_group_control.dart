// lib/core/ui/controls/display/avatar_group_control.dart

import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

/// Displays a group of overlapping circular avatars with overflow counter.
///
/// Shows profile images in a compact, overlapped layout. When the number
/// of avatars exceeds [maxVisible], a counter badge shows the remaining count.
///
/// Example:
/// ```
/// AvatarGroupControl(
///   avatarUrls: ['url1', 'url2', 'url3', 'url4', 'url5'],
///   maxVisible: 3,
///   avatarSize: 36,
///   label: 'Team members',
/// )
/// ```
class AvatarGroupControl extends UiControl {
  /// List of avatar image URLs or initials
  final List<String> avatarUrls;

  /// Maximum number of avatars to display before showing counter
  final int maxVisible;

  /// Size of each avatar in pixels
  final double avatarSize;

  /// Overlap percentage (0.0 to 1.0). Default 0.3 means 30% overlap
  final double overlapFactor;

  const AvatarGroupControl({
    super.key,
    required this.avatarUrls,
    this.maxVisible = 4,
    this.avatarSize = 40.0,
    this.overlapFactor = 0.3,
    super.label,
    super.wrapWithDecorator = false,
    super.isEnabled = true,
  })  : assert(maxVisible > 0, 'maxVisible must be greater than 0'),
        assert(avatarSize > 0, 'avatarSize must be greater than 0'),
        assert(overlapFactor >= 0 && overlapFactor < 1,
            'overlapFactor must be between 0.0 and 1.0');

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    if (avatarUrls.isEmpty) {
      return const SizedBox.shrink();
    }

    final visibleCount =
        avatarUrls.length > maxVisible ? maxVisible : avatarUrls.length;
    final remainingCount = avatarUrls.length - maxVisible;
    final overlapOffset = avatarSize * (1 - overlapFactor);

    // Calculate total width
    final totalWidth = remainingCount > 0
        ? (visibleCount * overlapOffset) + avatarSize
        : ((visibleCount - 1) * overlapOffset) + avatarSize;

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Avatar stack
        SizedBox(
          height: avatarSize,
          width: totalWidth,
          child: Stack(
            children: [
              // Visible avatars
              for (int i = 0; i < visibleCount; i++)
                Positioned(
                  left: i * overlapOffset,
                  child: _buildAvatar(
                    context,
                    avatarUrls[i],
                    cs,
                  ),
                ),

              // Counter for remaining avatars
              if (remainingCount > 0)
                Positioned(
                  left: visibleCount * overlapOffset,
                  child: _buildCounterAvatar(
                    context,
                    remainingCount,
                    cs,
                  ),
                ),
            ],
          ),
        ),

        // Optional label
        if (label != null && label!.isNotEmpty) ...[
          const SizedBox(height: LayoutConstants.spacing8),
          Text(
            label!,
            style: tt.bodySmall?.copyWith(
              color: cs.onSurfaceVariant,
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildAvatar(
    BuildContext context,
    String avatarUrl,
    ColorScheme cs,
  ) {
    return Container(
      width: avatarSize,
      height: avatarSize,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(
          color: cs.surface,
          width: 2,
        ),
        // Add shadow for better separation
        boxShadow: [
          BoxShadow(
            color: cs.shadow.withValues(alpha: 0.1),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: ClipOval(
        child: _buildAvatarContent(avatarUrl, cs),
      ),
    );
  }

  Widget _buildAvatarContent(String avatarUrl, ColorScheme cs) {
    // Network image
    if (avatarUrl.startsWith('http://') || avatarUrl.startsWith('https://')) {
      return Image.network(
        avatarUrl,
        fit: BoxFit.cover,
        loadingBuilder: (context, child, loadingProgress) {
          if (loadingProgress == null) return child;
          return _buildLoadingAvatar(cs);
        },
        errorBuilder: (context, error, stackTrace) {
          return _buildInitialsAvatar('?', cs);
        },
      );
    }

    // Asset image
    if (avatarUrl.startsWith('assets/')) {
      return Image.asset(
        avatarUrl,
        fit: BoxFit.cover,
        errorBuilder: (context, error, stackTrace) {
          return _buildInitialsAvatar('?', cs);
        },
      );
    }

    // Treat as initials (1-2 characters)
    final initials = avatarUrl.length <= 2
        ? avatarUrl.toUpperCase()
        : avatarUrl.substring(0, 2).toUpperCase();
    return _buildInitialsAvatar(initials, cs);
  }

  Widget _buildInitialsAvatar(String initials, ColorScheme cs) {
    return Container(
      width: avatarSize,
      height: avatarSize,
      decoration: BoxDecoration(
        color: cs.primaryContainer,
        shape: BoxShape.circle,
      ),
      child: Center(
        child: Text(
          initials,
          style: TextStyle(
            color: cs.onPrimaryContainer,
            fontSize: avatarSize * 0.4,
            fontWeight: FontWeight.w600,
            letterSpacing: -0.5,
          ),
        ),
      ),
    );
  }

  Widget _buildLoadingAvatar(ColorScheme cs) {
    return Container(
      width: avatarSize,
      height: avatarSize,
      decoration: BoxDecoration(
        color: cs.surfaceContainerHighest,
        shape: BoxShape.circle,
      ),
      child: Center(
        child: SizedBox(
          width: avatarSize * 0.4,
          height: avatarSize * 0.4,
          child: CircularProgressIndicator(
            strokeWidth: 2,
            color: cs.primary,
          ),
        ),
      ),
    );
  }

  Widget _buildCounterAvatar(
    BuildContext context,
    int count,
    ColorScheme cs,
  ) {
    final displayCount = count > 99 ? '99+' : '+$count';

    return Container(
      width: avatarSize,
      height: avatarSize,
      decoration: BoxDecoration(
        color: cs.primary.withValues(alpha: 0.15),
        shape: BoxShape.circle,
        border: Border.all(
          color: cs.surface,
          width: 2,
        ),
        boxShadow: [
          BoxShadow(
            color: cs.shadow.withValues(alpha: 0.1),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Center(
        child: Text(
          displayCount,
          style: TextStyle(
            color: cs.primary,
            fontSize: avatarSize * 0.32,
            fontWeight: FontWeight.w700,
            letterSpacing: -0.5,
          ),
        ),
      ),
    );
  }
}

