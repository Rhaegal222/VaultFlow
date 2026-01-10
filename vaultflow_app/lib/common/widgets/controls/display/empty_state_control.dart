// lib/core/ui/controls/display/empty_state_control.dart

import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';

/// Widget placeholder for empty states with icon, title, message and optional action.
///
/// Example:
/// ```
/// EmptyStateControl(
///   icon: Icons.inbox,
///   title: 'No tasks yet',
///   message: 'Create your first task to get started',
///   actionLabel: 'Create Task',
///   onAction: () => createTask(),
/// )
/// ```
class EmptyStateControl extends UiControl {
  final IconData icon;
  final String title;
  final String? message;
  final String? actionLabel;
  final VoidCallback? onAction;
  final bool fullPage;

  const EmptyStateControl({
    super.key,
    required this.icon,
    required this.title,
    this.message,
    this.actionLabel,
    this.onAction,
    this.fullPage = false,
    super.wrapWithDecorator = false,
  });

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final Widget content = Padding(
      padding: const EdgeInsets.all(LayoutConstants.spacing24),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        crossAxisAlignment: CrossAxisAlignment.center,
        mainAxisSize: MainAxisSize.min,
        children: [
          // Icon container
          Container(
            width: 80,
            height: 80,
            decoration: BoxDecoration(
              color: cs.primary.withValues(alpha: 0.1),
              shape: BoxShape.circle,
            ),
            child: Icon(
              icon,
              size: 40,
              color: cs.primary,
            ),
          ),

          const SizedBox(height: 20),

          // Title
          Text(
            title,
            style: tt.titleLarge?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.onSurface,
            ),
            textAlign: TextAlign.center,
          ),

          // Message
          if (message != null && message!.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              message!,
              style: tt.bodyMedium?.copyWith(
                color: cs.onSurfaceVariant,
              ),
              textAlign: TextAlign.center,
              maxLines: 3,
              overflow: TextOverflow.ellipsis,
            ),
          ],

          // Action button
          if (actionLabel != null &&
              actionLabel!.isNotEmpty &&
              onAction != null) ...[
            const SizedBox(height: 24),
            ControlButton(
              label: actionLabel!,
              onPressed: onAction,
              variant: ButtonVariant.link,
              height: 40,
            ),
          ],
        ],
      ),
    );

    if (fullPage) {
      return LayoutBuilder(builder: (context, constraints) {
        // If we are in a scrollable (like ListView), maxHeight will be infinite.
        // We fallback to a calculated height based on screen size to avoid the crash
        // and still provide vertical centering.
        double minHeight = constraints.maxHeight;

        if (!minHeight.isFinite) {
          final screenHeight = MediaQuery.of(context).size.height;
          final viewPadding = MediaQuery.of(context).viewPadding;
          // Approximate height: Screen - Top/Bottom Safe Area - AppBar/Header buffer
          minHeight = screenHeight - viewPadding.top - viewPadding.bottom - 200;
        }

        return ConstrainedBox(
          constraints: BoxConstraints(
            minHeight: minHeight > 0 ? minHeight : 0,
          ),
          child: Center(child: content),
        );
      });
    }

    return Center(
      child: content,
    );
  }
}

