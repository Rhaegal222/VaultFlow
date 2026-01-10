// lib/app/presentation/navigation/skins/minimal_nav_bar.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_style.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_constants.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/extensions/dynamic_decorator_extensions.dart';

class AttachedNavBar extends NavBar {
  const AttachedNavBar({
    super.key,
    required super.items,
    required super.currentRoute,
    required super.onTapRoute,
    super.style = NavBarStyle.attached,
    super.padding = NavConstants.defaultPadding,
    super.margin,
    super.itemFilter,
  });

  @override
  State<AttachedNavBar> createState() => _MinimalNavBarState();
}

class _MinimalNavBarState extends NavBarState<AttachedNavBar> {
  static const Duration _kAnimDuration = Duration(milliseconds: 200);

  @override
  Widget build(BuildContext context) {
    // Override build to bypass the switch in NavBarState
    // and provide specific implementation for Minimal style.
    return _buildMinimal(context);
  }

  Widget _buildMinimal(BuildContext context) {
    final items = effectiveItems;
    if (items.isEmpty) return const SizedBox.shrink();

    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    final safeBottom = MediaQuery.of(context).padding.bottom / 1.5;
    final totalHeight = NavConstants.barHeight + safeBottom;

    final bar = SizedBox(
      height: totalHeight,
      child: Padding(
        padding: EdgeInsets.only(bottom: safeBottom),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: items.asMap().entries.map((e) {
            final item = e.value;
            final isSelected = isRouteSelected(item);

            return Expanded(
              child: Material(
                color: Colors.transparent,
                child: InkWell(
                  onTap: item.disabled ? null : () => onTapItem(item),
                  borderRadius:
                      BorderRadius.circular(NavConstants.barHeight / 2),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(
                        isSelected ? item.selectedIcon : item.icon,
                        color: cs.onSurface,
                        size: NavConstants.iconSize,
                      ),
                      const SizedBox(height: 4),
                      AnimatedContainer(
                        duration: _kAnimDuration,
                        curve: Curves.easeInOut,
                        height: 2,
                        width: isSelected ? 24 : 0,
                        decoration: BoxDecoration(
                          color: cs.onSurface,
                          borderRadius: BorderRadius.circular(1),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            );
          }).toList(),
        ),
      ),
    ).applyCurrentDecorator(context,
        tightMaxHeight: totalHeight, border: null, borderRadius: 0);

    return bar;
  }

  // Abstract methods from NavBarState that we don't use but must implement
  // if they were abstract. However, in NavBarState they are just protected methods
  // that are called by the base build(). Since we override build(), we don't strictly
  // need to implement them if they are not abstract in the base class.
  // Checking NavBarState definition:
  // @protected Widget buildStandard(BuildContext context);
  // They are abstract in the base class?
  // "abstract class NavBarState ... { ... @protected Widget buildStandard(BuildContext context); }"
  // Yes, they seem to be abstract methods (no body).
  // So we must implement them or make this class abstract.
  // We'll implement them as stubs since they won't be used.

  @override
  Widget buildStandard(BuildContext context) => const SizedBox.shrink();

  @override
  Widget buildPill(BuildContext context) => const SizedBox.shrink();

  @override
  Widget buildPillWithDot(BuildContext context) => const SizedBox.shrink();
}

