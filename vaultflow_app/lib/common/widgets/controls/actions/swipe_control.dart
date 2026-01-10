// lib/core/ui/controls/actions/swipe_control.dart
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/controls/base/control_decoration.dart';

/// Modello per un’azione di swipe.
class SwipeAction {
  final IconData icon;
  final String label;
  final Color color;
  final Future<void> Function()? onTriggered;

  const SwipeAction({
    required this.icon,
    required this.label,
    required this.color,
    this.onTriggered,
  });
}

/// Tile “UiControl” con swipe laterale stile Gmail.
/// - start→end: [onSwipeRight]
/// - end→start: [onSwipeLeft]
/// - long-press: [onLongPress] (es. selezione)
/// - tap: [onTap]
class SwipeControl extends UiControl {
  final String? subtitle;
  final IconData icon;
  final Color color;

  /// Contenuto personalizzato. Se valorizzato, sostituisce il tile interno.
  /// In questo caso non viene applicata la decorazione standard del control qui,
  /// si assume che il child gestisca stile e layout.
  final Widget? child;

  final VoidCallback? onTap;
  final VoidCallback? onLongPress;

  final SwipeAction? onSwipeLeft; // end→start
  final SwipeAction? onSwipeRight; // start→end

  final bool selected;

  const SwipeControl({
    super.key,
    required super.label,
    this.subtitle,
    required this.icon,
    required this.color,
    this.child,
    this.onTap,
    this.onLongPress,
    this.onSwipeLeft,
    this.onSwipeRight,
    this.selected = false,
    super.isEnabled,
    super.isDestructive,
    super.pillText,
    super.pillColor,
    super.size,
  }) : super(
          // Gestiamo noi la decorazione per permettere l’uso di Dismissible.
          wrapWithDecorator: false,
        );

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final effectiveAccent = isDestructive
        ? cs.error
        : (isEnabled ? color : cs.onSurface.withValues(alpha: 0.40));

    // Se c'è un child, lo uso direttamente; altrimenti costruisco il tile di default.
    final base = child ?? _buildTile(context, cs, effectiveAccent);

    // Applico la decorazione standard solo quando NON c'è un child personalizzato,
    // e gestisco qui la pill.
    final decorated = (child == null)
        ? Stack(
            children: [
              base.applyControlWrapper(
                context: context,
                wrapWithDecorator: true,
              ),
              if (pillText != null && pillText!.isNotEmpty)
                Positioned(
                  right: LayoutConstants.spacing16,
                  top: LayoutConstants.spacing6,
                  child: ControlPill(text: pillText!, color: pillColor),
                ),
            ],
          )
        : base;

    // Il Dismissible avvolge l’intero contenuto per i background di swipe.
    return Dismissible(
      key: key ?? ValueKey('swipe_${label.hashCode}'),
      direction: _dismissDirection,
      background: _buildSwipeBg(
        context,
        onSwipeRight,
        isStartToEnd: true,
        // niente margin se c'è un child che gestisce già i propri spazi
        margin: child == null
            ? const EdgeInsets.symmetric(vertical: LayoutConstants.spacing8)
            : EdgeInsets.zero,
      ),
      secondaryBackground: _buildSwipeBg(
        context,
        onSwipeLeft,
        isStartToEnd: false,
        margin: child == null
            ? const EdgeInsets.symmetric(vertical: LayoutConstants.spacing8)
            : EdgeInsets.zero,
      ),
      confirmDismiss: (dir) async {
        final isStartToEnd = dir == DismissDirection.startToEnd;
        final action = isStartToEnd ? onSwipeRight : onSwipeLeft;
        if (action == null) return false;
        await action.onTriggered?.call();
        return false; // non rimuovere il widget dalla lista
      },
      child: decorated,
    );
  }

  Widget _buildTile(
      BuildContext context, ColorScheme cs, Color effectiveAccent) {
    return Material(
      color: selected ? cs.surfaceBright : Colors.transparent,
      child: InkWell(
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        onTap: isEnabled ? onTap : null,
        onLongPress: isEnabled ? onLongPress : null,
        child: Padding(
          padding: const EdgeInsets.all(LayoutConstants.spacing16),
          child: Row(
            children: [
              _leadingIcon(effectiveAccent),
              const SizedBox(width: LayoutConstants.spacing12),
              Expanded(child: _texts(context, cs)),
            ],
          ),
        ),
      ),
    );
  }

  Widget _leadingIcon(Color effectiveAccent) {
    return Container(
      width: 48,
      height: 48,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(LayoutConstants.radius12),
      ),
      alignment: Alignment.center,
      child: selected
          ? Icon(PhosphorIcons.check(PhosphorIconsStyle.light),
              color: effectiveAccent, size: 24)
          : Icon(icon, color: effectiveAccent, size: 24),
    );
  }

  Widget _texts(BuildContext context, ColorScheme cs) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label!,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: tt.titleMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: isEnabled ? cs.onSurface : cs.onSurfaceVariant,
          ),
        ),
        if (subtitle != null && subtitle!.isNotEmpty) ...[
          const SizedBox(height: 2),
          Text(
            subtitle!,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: tt.bodySmall?.copyWith(color: cs.onSurfaceVariant),
          ),
        ],
      ],
    );
  }

  // BG Gmail-like con icona+testo e colore d’azione.
  Widget _buildSwipeBg(
    BuildContext context,
    SwipeAction? action, {
    required bool isStartToEnd,
    EdgeInsetsGeometry margin = const EdgeInsets.symmetric(
      vertical: LayoutConstants.spacing8,
    ),
  }) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final a = action;
    final bg = (a?.color ?? cs.primary).withValues(alpha: .16);
    final fg = a?.color ?? cs.primary;

    return Container(
      margin: margin,
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
      ),
      padding:
          const EdgeInsets.symmetric(horizontal: LayoutConstants.spacing20),
      alignment: isStartToEnd ? Alignment.centerLeft : Alignment.centerRight,
      child: Row(
        mainAxisAlignment:
            isStartToEnd ? MainAxisAlignment.start : MainAxisAlignment.end,
        children: [
          Icon(a?.icon ?? Icons.swipe_rounded, color: fg, size: 22),
          const SizedBox(width: 10),
          Flexible(
            child: Text(
              a?.label ?? '',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w700,
              ).copyWith(color: fg),
            ),
          ),
        ],
      ),
    );
  }

  DismissDirection get _dismissDirection {
    if (onSwipeLeft != null && onSwipeRight != null) {
      return DismissDirection.horizontal;
    }
    if (onSwipeRight != null) return DismissDirection.startToEnd;
    if (onSwipeLeft != null) return DismissDirection.endToStart;
    return DismissDirection.none;
  }
}

