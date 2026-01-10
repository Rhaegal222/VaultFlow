import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_item.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_style.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/skins/attached_nav_bar.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/skins/rounded_nav_bar.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

/// Custom single-selection widget for choosing navigation bar style.
/// Displays a grid of style options with real widget previews.
class NavigationBarStylePickerWidget extends StatelessWidget {
  final NavBarStyle selectedStyle;
  final ValueChanged<NavBarStyle> onChanged;

  const NavigationBarStylePickerWidget({
    super.key,
    required this.selectedStyle,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        _buildRow(context, [
          NavBarStyle.standard,
          NavBarStyle.pill,
        ]),
        const SizedBox(height: 12),
        _buildRow(context, [
          NavBarStyle.pillWithDot,
          NavBarStyle.attached,
        ]),
      ],
    );
  }

  Widget _buildRow(BuildContext context, List<NavBarStyle> styles) {
    return Row(
      children: styles.map((style) {
        return Expanded(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 6.0),
            child: _StylePreviewCard(
              style: style,
              isSelected: selectedStyle == style,
              onTap: () => onChanged(style),
            ),
          ),
        );
      }).toList(),
    );
  }
}

class _StylePreviewCard extends StatelessWidget {
  final NavBarStyle style;
  final bool isSelected;
  final VoidCallback onTap;

  const _StylePreviewCard({
    required this.style,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        decoration: BoxDecoration(
          color: isSelected ? cs.primary.withValues(alpha: 0.1) : cs.surface,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isSelected ? cs.primary : cs.outlineVariant,
            width: isSelected ? 2 : 1,
          ),
        ),
        child: Padding(
          padding: const EdgeInsets.all(4.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Preview Area
              SizedBox(
                height: 60,
                child: ClipRRect(
                  borderRadius:
                      const BorderRadius.vertical(top: Radius.circular(14)),
                  child: IgnorePointer(
                    child: Center(
                      child: FittedBox(
                        fit: BoxFit.scaleDown,
                        child: SizedBox(
                          width: 200,
                          child: Padding(
                            padding: const EdgeInsets.all(4.0),
                            child: _buildNavBar(context, style),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ),
              // Label
              Padding(
                padding: const EdgeInsets.all(8.0),
                child: Text(
                  _getLabel(context, style),
                  style: TextStyle(
                    color: isSelected ? cs.primary : cs.onSurface,
                    fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
                    fontSize: 12,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  String _getLabel(BuildContext context, NavBarStyle style) {
    switch (style) {
      case NavBarStyle.standard:
        return context.l10n.profile_navbar_style_standard;
      case NavBarStyle.pill:
        return context.l10n.profile_navbar_style_rounded;
      case NavBarStyle.pillWithDot:
        return context.l10n.profile_navbar_style_dot;
      case NavBarStyle.attached:
        return context.l10n.profile_navbar_style_attached;
    }
  }

  Widget _buildNavBar(BuildContext context, NavBarStyle style) {
    final items = [
      NavBarItem(
          icon: PhosphorIcons.house(PhosphorIconsStyle.light),
          activeIcon: PhosphorIcons.house(PhosphorIconsStyle.fill),
          label: context.l10n.profile_navbar_preview_home,
          route: '0'),
      NavBarItem(
          icon: PhosphorIcons.user(PhosphorIconsStyle.light),
          activeIcon: PhosphorIcons.user(PhosphorIconsStyle.fill),
          label: context.l10n.profile_navbar_preview_profile,
          route: '1'),
    ];

    switch (style) {
      case NavBarStyle.standard:
        return RoundedNavBar(
            items: items,
            currentRoute: '0',
            onTapRoute: (_) {},
            style: NavBarStyle.standard);
      case NavBarStyle.pill:
        return RoundedNavBar(
            items: items,
            currentRoute: '0',
            onTapRoute: (_) {},
            style: NavBarStyle.pill);
      case NavBarStyle.pillWithDot:
        return RoundedNavBar(
            items: items,
            currentRoute: '0',
            onTapRoute: (_) {},
            style: NavBarStyle.pillWithDot);
      case NavBarStyle.attached:
        return AttachedNavBar(
            items: items,
            currentRoute: '0',
            onTapRoute: (_) {},
            style: NavBarStyle.attached);
    }
  }
}

