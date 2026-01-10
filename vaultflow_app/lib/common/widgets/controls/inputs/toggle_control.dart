// toggle_control.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

class ToggleControl extends UiControl {
  final IconData icon;
  final String? subtitle;
  final Color? color;
  final bool value;
  final ValueChanged<bool> onChanged;

  const ToggleControl({
    super.key,
    required this.icon,
    required String super.label,
    required this.value,
    required this.onChanged,
    this.subtitle,
    this.color,
    super.isEnabled,
    super.isDestructive,
    super.wrapWithDecorator,
    super.pillText,
    super.pillColor,
    super.size,
    super.requiredPermissions,
    super.accessPolicy,
  });

  /// Variante "light"
  factory ToggleControl.light({
    Key? key,
    required IconData icon,
    required String label,
    String? subtitle,
    Color? color,
    required bool value,
    required ValueChanged<bool> onChanged,
    bool wrapWithDecorator = true,
  }) {
    return ToggleControl(
      key: key,
      icon: icon,
      label: label,
      subtitle: subtitle,
      color: color,
      value: value,
      onChanged: onChanged,
      wrapWithDecorator: wrapWithDecorator,
    );
  }

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final effectiveColor = isDestructive ? cs.error : (color ?? cs.primary);

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: isEnabled ? () => onChanged(!value) : null,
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
              Switch(
                value: value,
                onChanged: isEnabled ? onChanged : null,
                activeThumbColor: effectiveColor,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

