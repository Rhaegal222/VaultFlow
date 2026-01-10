// lib/common/widgets/controls/actions/base_tile_control.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

/// Base tile control senza trailing icon.
/// Usato come base per NavigationControl e SelectionControl.
class BaseTileControl extends UiControl {
  final IconData icon;
  final String? subtitle;
  final Color? color;
  final VoidCallback? onTap;
  final VoidCallback? onLongPress;
  final Widget? trailing;
  final bool isSelected;

  const BaseTileControl({
    super.key,
    required String super.label,
    required this.icon,
    this.subtitle,
    this.color,
    this.onTap,
    this.onLongPress,
    this.trailing,
    this.isSelected = false,
    super.isEnabled,
    super.isDestructive,
    super.wrapWithDecorator,
    super.pillText,
    super.pillColor,
    super.size,
    super.requiredPermissions,
    super.accessPolicy,
  });

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final effectiveColor = isDestructive ? cs.error : (color ?? cs.primary);

    final backgroundColor = isSelected
        ? effectiveColor.withValues(alpha: 0.08)
        : Colors.transparent;

    return Material(
      color: backgroundColor,
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        onTap: isEnabled ? onTap : null,
        onLongPress: isEnabled ? onLongPress : null,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Container(
                width: 44,
                height: 44,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: isSelected
                      ? effectiveColor.withValues(alpha: 0.20)
                      : effectiveColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: effectiveColor, size: 24),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (label != null)
                      Text(
                        label!,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: tt.bodyLarge!.copyWith(
                          color: isSelected ? effectiveColor : cs.onSurface,
                          fontWeight:
                              isSelected ? FontWeight.w600 : FontWeight.w500,
                        ),
                      ),
                    if (subtitle != null) ...[
                      const SizedBox(height: 2),
                      Text(
                        subtitle!,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: tt.bodyMedium!.copyWith(
                          color: cs.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              if (trailing != null) ...[
                const SizedBox(width: 8),
                trailing!,
              ],
            ],
          ),
        ),
      ),
    );
  }
}

