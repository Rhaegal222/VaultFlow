// lib/core/ui/controls/actions/navigation_control.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/base_tile_control.dart';

/// NavigationControl: tile con freccia a destra per navigazione.
/// Estende BaseTileControl aggiungendo la trailing icon freccia.
class NavigationControl extends BaseTileControl {
  const NavigationControl({
    super.key,
    required super.label,
    required super.icon,
    super.subtitle,
    super.color,
    super.onTap,
    super.isEnabled,
    super.isDestructive,
    super.wrapWithDecorator,
    super.pillText,
    super.pillColor,
    super.size,
    super.requiredPermissions,
    super.accessPolicy,
  }) : super(
          isSelected: false,
          trailing: null,
        );

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final effectiveColor = isDestructive ? cs.error : (color ?? cs.primary);

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: isEnabled ? onTap : null,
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
                  color: effectiveColor.withValues(alpha: 0.12),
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
                          color: cs.onSurface,
                          fontWeight: FontWeight.w600,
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
              const SizedBox(width: 8),
              Icon(Icons.chevron_right, color: cs.onSurfaceVariant, size: 20),
            ],
          ),
        ),
      ),
    );
  }
}

