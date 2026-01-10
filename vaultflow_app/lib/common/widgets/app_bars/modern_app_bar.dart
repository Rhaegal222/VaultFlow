// lib/core/widgets/modern_app_bar.dart
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/base/control_decoration.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/access/policy_gate.dart';
import 'package:vaultflow_app/features/auth/domain/entities/policy.dart';

typedef AppBarAction = VoidCallback;

class ModernAppBar extends StatelessWidget implements PreferredSizeWidget {
  final String? title;
  final Widget? titleWidget;

  /// Back handling
  final bool showBackButton;
  final VoidCallback? onBackPressed;
  final String? backRoute;

  /// Azioni a destra (max 3 verranno renderizzate).
  final List<IconButtonSpec> actions;

  /// Campanella notifiche opzionale (puoi metterla da sola o insieme alle altre).
  final NotificationSpec? notification;

  final bool centerTitle;
  final Color? backgroundColor;
  final bool showElevation;
  final double titleSize;
  final FontWeight titleWeight;
  final EdgeInsetsGeometry? padding;

  const ModernAppBar({
    super.key,
    this.title,
    this.titleWidget,
    this.showBackButton = true,
    this.onBackPressed,
    this.backRoute,
    this.actions = const [],
    this.notification,
    this.centerTitle = false,
    this.backgroundColor,
    this.showElevation = false,
    this.titleSize = 20,
    this.titleWeight = FontWeight.w600,
    this.padding,
  });

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight + 12);

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;

    // Limita a 3 azioni per evitare overflow
    final List<IconButtonSpec> effectiveActions =
        actions.length > 3 ? actions.sublist(0, 3) : actions;

    return SafeArea(
      bottom: false,
      child: Padding(
        padding: padding ??
            const EdgeInsets.only(
                left: LayoutConstants.spacing16,
                right: LayoutConstants.spacing16,
                bottom: LayoutConstants.spacing4),
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 44.0),
          child: Row(
            children: [
              if (showBackButton) _buildBackButton(context),
              if (showBackButton)
                const SizedBox(width: LayoutConstants.spacing12),

              // Titolo
              if (title != null || titleWidget != null) ...[
                Expanded(
                  child: Align(
                    heightFactor: titleWidget == null ? 2 : 0,
                    alignment:
                        centerTitle ? Alignment.center : Alignment.centerLeft,
                    child: titleWidget ??
                        Text(
                          title!,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: tt.titleLarge?.copyWith(
                            fontSize: titleSize,
                            fontWeight: titleWeight,
                          ),
                          textAlign:
                              centerTitle ? TextAlign.center : TextAlign.start,
                        ),
                  ),
                ),
              ],

              if (notification != null) ...[
                const SizedBox(width: LayoutConstants.spacing12),
                _buildNotification(context, notification!),
              ],
              for (final spec in effectiveActions) ...[
                const SizedBox(width: LayoutConstants.spacing8),
                _buildAction(context, spec),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildBackButton(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final btn = SizedBox(
      width: 44,
      height: 44,
      child: IconButton(
        onPressed: () {
          if (onBackPressed != null) {
            onBackPressed!();
            return;
          }
          final go = GoRouter.maybeOf(context);
          if (go != null && go.canPop()) {
            context.pop();
          } else if (Navigator.of(context).canPop()) {
            Navigator.of(context).pop();
          } else if (backRoute != null) {
            context.go(backRoute!);
          }
        },
        icon: Icon(
          PhosphorIcons.arrowLeft(PhosphorIconsStyle.light),
          size: 22,
          color: cs.onSurface.withValues(alpha: 0.8),
        ),
      ),
    );

    // Applica il DECORATOR standard dell’app (pill/tonal coerente)
    return btn.applyControlWrapper(context: context, wrapWithDecorator: true);
  }

  Widget _buildAction(BuildContext context, IconButtonSpec spec) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    Widget iconWidget =
        Icon(spec.icon, size: 22, color: spec.color ?? cs.primary);

    // Add badge overlay if specified
    if (spec.showBadge) {
      iconWidget = Stack(
        clipBehavior: Clip.none,
        children: [
          iconWidget,
          Positioned(
            right: -4,
            top: -4,
            child: Container(
              width: 10,
              height: 10,
              decoration: BoxDecoration(
                color: spec.badgeColor ?? Colors.red,
                shape: BoxShape.circle,
              ),
            ),
          ),
        ],
      );
    }

    final btn = SizedBox(
      width: 44,
      height: 44,
      child: IconButton(
        onPressed: spec.onPressed,
        icon: iconWidget,
      ),
    );

    final wrappedBtn =
        btn.applyControlWrapper(context: context, wrapWithDecorator: true);

    if (spec.policy != null) {
      return PolicyGate(
        policy: spec.policy!,
        child: wrappedBtn,
        fallback: const SizedBox(width: 44, height: 44),
      );
    }

    return wrappedBtn;
  }

  Widget _buildNotification(BuildContext context, NotificationSpec spec) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    final base = SizedBox(
      width: 44,
      height: 44,
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Positioned.fill(
            child: IconButton(
              onPressed: spec.onTap,
              icon: Icon(
                spec.icon ?? PhosphorIcons.bell(PhosphorIconsStyle.light),
                size: 22,
                color: spec.color ?? cs.primary,
              ),
            ),
          ),
          if ((spec.unreadCount ?? 0) > 0)
            Positioned(
              right: -2,
              top: -2,
              child: _buildBadge(
                context,
                count: spec.unreadCount!,
                backgroundColor: cs.error,
                textColor: cs.onError,
              ),
            ),
        ],
      ),
    );

    return base.applyControlWrapper(context: context, wrapWithDecorator: true);
  }

  // Badge numerico compatto (es. 1, 2, …, 99+)
  Widget _buildBadge(
    BuildContext context, {
    required int count,
    Color? backgroundColor,
    Color? textColor,
  }) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final bg = backgroundColor ?? cs.error;
    final fg = textColor ?? cs.onError;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(LayoutConstants.radius8),
        border: Border.all(
          color: theme.scaffoldBackgroundColor,
          width: 1, // stacca dal pill sottostante
        ),
      ),
      constraints: const BoxConstraints(minWidth: 18, minHeight: 16),
      child: Text(
        count > 99 ? '99+' : '$count',
        style: TextStyle(color: fg, fontSize: 10, fontWeight: FontWeight.w700),
        textAlign: TextAlign.center,
      ),
    );
  }
}

class IconButtonSpec {
  final IconData icon;
  final VoidCallback onPressed;
  final String? tooltip;
  final Color? color;
  final Policy? policy;
  final bool showBadge;
  final Color? badgeColor;

  const IconButtonSpec({
    required this.icon,
    required this.onPressed,
    this.tooltip,
    this.color,
    this.policy,
    this.showBadge = false,
    this.badgeColor,
  });
}

class NotificationSpec {
  final int? unreadCount;
  final VoidCallback? onTap;
  final String? tooltip;
  final IconData? icon;
  final Color? color;

  const NotificationSpec({
    this.unreadCount,
    this.onTap,
    this.tooltip,
    this.icon,
    this.color,
  });
}

