// lib/core/ui/navigation/navbar/skins/rounded_nav_bar.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_item.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_style.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_constants.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/extensions/dynamic_decorator_extensions.dart';

class RoundedNavBar extends NavBar {
  const RoundedNavBar({
    super.key,
    required super.items,
    required super.currentRoute,
    required super.onTapRoute,
    super.style = NavBarStyle.standard,
    super.padding = NavConstants.defaultPadding,
    super.margin,
    super.itemFilter,
  });

  @override
  State<RoundedNavBar> createState() => _RoundedNavBarState();
}

class _RoundedNavBarState extends NavBarState<RoundedNavBar> {
  static const Duration _kAnimDuration = Duration(milliseconds: 240);

  late final AnimationController _scaleCtrl;
  late final Animation<double> scaleAnimation;
  int _lastIndex = 0;

  @override
  void initState() {
    super.initState();
    _scaleCtrl = AnimationController(vsync: this, duration: _kAnimDuration);
    scaleAnimation = Tween<double>(begin: 0.9, end: 1.0).animate(
        CurvedAnimation(parent: _scaleCtrl, curve: Curves.easeOutBack));
    _scaleCtrl.value = 1.0;
    _lastIndex = _computeCurrentIndex();
  }

  @override
  void didUpdateWidget(covariant RoundedNavBar oldWidget) {
    super.didUpdateWidget(oldWidget);
    final idx = _computeCurrentIndex();
    if (idx != _lastIndex) {
      _lastIndex = idx;
      _scaleCtrl
        ..value = 0.9
        ..forward();
    }
  }

  @override
  void dispose() {
    _scaleCtrl.dispose();
    super.dispose();
  }

  int _computeCurrentIndex() {
    final items = effectiveItems;
    final i = items.indexWhere((e) => isRouteSelected(e));
    return i < 0 ? 0 : i;
  }

  Color getItemColor(BuildContext context, bool isSelected, bool disabled) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    if (disabled) return cs.onSurface.withValues(alpha: 0.4);
    return isSelected ? cs.primary : cs.onSurfaceVariant;
  }

  @override
  Widget build(BuildContext context) {
    final bar = switch (widget.style) {
      NavBarStyle.standard => buildStandard(context),
      NavBarStyle.pill => buildPill(context),
      NavBarStyle.pillWithDot => buildPillWithDot(context),
      NavBarStyle.attached => buildStandard(context),
    };

    if (widget.margin != null) {
      return Padding(padding: widget.margin!, child: bar);
    }
    return bar;
  }

  @override
  Widget buildStandard(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final items = effectiveItems;
    if (items.isEmpty) return const SizedBox.shrink();

    return SizedBox(
      height: NavConstants.barHeight,
      child: Padding(
        padding: widget.padding!,
        child: Row(
          children: items.asMap().entries.map((e) {
            final item = e.value;
            final isSelected = isRouteSelected(item);
            return buildNavItem(
              cs: cs,
              item: item,
              isSelected: isSelected,
              index: e.key,
            );
          }).toList(),
        ),
      ),
    ).applyCurrentDecorator(
      context,
      tightMaxHeight: NavConstants.barHeight,
      borderRadius: widget.style == NavBarStyle.attached ? 0 : null,
    );
  }

  @override
  Widget buildPill(BuildContext context) {
    final items = effectiveItems;
    if (items.isEmpty) return const SizedBox.shrink();

    return SizedBox(
      height: NavConstants.barHeight,
      child: Padding(
        padding: widget.padding!,
        child: Center(
          child: ConstrainedBox(
            constraints: BoxConstraints(maxWidth: items.length * 120.0),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: items.asMap().entries.map((e) {
                final item = e.value;
                final isSelected = isRouteSelected(item);
                final color = getItemColor(context, isSelected, item.disabled);
                final iconSize = isSelected
                    ? NavConstants.iconSize * 1.2
                    : NavConstants.iconSize;

                return Expanded(
                  child: Material(
                    color: Colors.transparent,
                    child: InkWell(
                      onTap: item.disabled ? null : () => onTapItem(item),
                      borderRadius:
                          BorderRadius.circular(NavConstants.barHeight),
                      child: Center(
                        child: isSelected
                            ? _buildSelectedPillItem(
                                context, item, color, iconSize)
                            : _buildUnselectedPillItem(
                                context, item, color, iconSize),
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
          ),
        ),
      ),
    ).applyCurrentDecorator(context, tightMaxHeight: NavConstants.barHeight);
  }

  @override
  Widget buildPillWithDot(BuildContext context) {
    final items = effectiveItems;
    if (items.isEmpty) return const SizedBox.shrink();

    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final idx = _computeCurrentIndex();

    return Container(
      height: NavConstants.barHeight,
      constraints: const BoxConstraints(maxHeight: NavConstants.barHeight),
      child: Padding(
        padding: widget.padding!,
        child: LayoutBuilder(
          builder: (ctx, bc) {
            final cellW = bc.maxWidth / items.length;
            final pillW = cellW * 0.8;
            final pillH = NavConstants.barHeight * 0.65;
            final dotSize = NavConstants.iconSize * 0.25;
            final spacing = 6.0;
            final left = idx * cellW + (cellW - pillW) / 2;
            final top =
                (NavConstants.barHeight - pillH - dotSize - spacing) / 2;

            return SizedBox(
              height: NavConstants.barHeight,
              child: Stack(
                alignment: Alignment.center,
                children: [
                  _buildPillBackgroundItems(context, items, cellW),
                  _buildAnimatedPillWithDot(
                    context,
                    cs,
                    items,
                    idx,
                    left,
                    top,
                    pillW,
                    pillH,
                    dotSize,
                    spacing,
                  ),
                ],
              ),
            );
          },
        ),
      ),
    ).applyCurrentDecorator(context, tightMaxHeight: NavConstants.barHeight);
  }

  Widget buildNavItem({
    required ColorScheme cs,
    required NavBarItem item,
    required bool isSelected,
    required int index,
  }) {
    final color = getItemColor(context, isSelected, item.disabled);

    return Expanded(
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: item.disabled ? null : () => onTapItem(item),
          borderRadius: BorderRadius.circular(16),
          child: Container(
            decoration: BoxDecoration(
              color: isSelected && (widget.style != NavBarStyle.standard)
                  ? cs.primary.withValues(alpha: 0.1)
                  : Colors.transparent,
              borderRadius: BorderRadius.circular(16),
            ),
            padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 8),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(isSelected ? item.selectedIcon : item.icon,
                    size: NavConstants.iconSize, color: color),
                const SizedBox(height: 6),
                Text(
                  item.label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: NavConstants.standardTextSize,
                    color: color,
                    fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildSelectedPillItem(
    BuildContext context,
    NavBarItem item,
    Color color,
    double iconSize,
  ) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return AnimatedContainer(
      duration: _kAnimDuration,
      curve: Curves.easeOutBack,
      constraints: const BoxConstraints(
        maxWidth: double.infinity,
        maxHeight: NavConstants.barHeight - 12,
      ),
      margin: const EdgeInsets.symmetric(horizontal: 3, vertical: 3),
      padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 12),
      decoration: BoxDecoration(
        color: cs.primary.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(30),
        border: Border.all(
          color: cs.primary.withValues(alpha: 0.3),
          width: 1,
        ),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ScaleTransition(
            scale: scaleAnimation,
            child: Icon(
              item.selectedIcon,
              color: color,
              size: (iconSize / 1.8).clamp(16.0, 22.0),
            ),
          ),
          const SizedBox(height: 3),
          Flexible(
            child: Text(
              item.label,
              overflow: TextOverflow.ellipsis,
              maxLines: 1,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize:
                    (NavConstants.standardTextSize - 1.5).clamp(10.0, 12.0),
                fontWeight: FontWeight.w600,
                color: color,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildUnselectedPillItem(
    BuildContext context,
    NavBarItem item,
    Color color,
    double iconSize,
  ) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(item.icon, color: color, size: iconSize.clamp(20.0, 24.0)),
        const SizedBox(height: 2),
        Text(
          item.label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          textAlign: TextAlign.center,
          style: TextStyle(
            fontSize: (NavConstants.standardTextSize - 2).clamp(10.0, 12.0),
            fontWeight: FontWeight.normal,
            color: color.withValues(alpha: 0.7),
          ),
        ),
      ],
    );
  }

  Widget _buildAnimatedPillWithDot(
    BuildContext context,
    ColorScheme cs,
    List<NavBarItem> items,
    int currentIndex,
    double left,
    double top,
    double pillW,
    double pillH,
    double dotSize,
    double spacing,
  ) {
    return Positioned(
      left: left,
      top: top,
      child: AnimatedContainer(
        duration: _kAnimDuration,
        curve: Curves.easeOutBack,
        child: ScaleTransition(
          scale: scaleAnimation,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: pillW,
                height: pillH,
                decoration: BoxDecoration(
                  color: cs.primary.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(pillH / 2),
                  border: Border.all(
                    color: cs.primary.withValues(alpha: 0.4),
                    width: 1.5,
                  ),
                ),
                child: Center(
                  child: Icon(
                    items[currentIndex].selectedIcon,
                    color: cs.primary,
                    size: (NavConstants.iconSize * 1.1).clamp(24.0, 30.0),
                  ),
                ),
              ),
              SizedBox(height: spacing),
              Container(
                width: dotSize,
                height: dotSize,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: RadialGradient(
                    colors: [cs.primary, cs.primary.withValues(alpha: 0.8)],
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: cs.primary.withValues(alpha: 0.6),
                      blurRadius: 8,
                      spreadRadius: 1,
                    ),
                  ],
                  border: Border.all(
                    color: Colors.white.withValues(alpha: 0.4),
                    width: 1.0,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPillBackgroundItems(
      BuildContext context, List<NavBarItem> items, double cellW) {
    return Row(
      children: items.asMap().entries.map((e) {
        final isSelected = e.key == _computeCurrentIndex();
        final item = e.value;
        final color = getItemColor(context, isSelected, item.disabled);

        return Expanded(
          child: SizedBox(
            width: cellW,
            height: NavConstants.barHeight,
            child: Material(
              color: Colors.transparent,
              child: InkWell(
                onTap: item.disabled ? null : () => onTapItem(item),
                borderRadius: BorderRadius.circular(NavConstants.barHeight / 2),
                child: Center(
                  child: Icon(
                    item.icon,
                    color: isSelected ? Colors.transparent : color,
                    size: NavConstants.iconSize,
                  ),
                ),
              ),
            ),
          ),
        );
      }).toList(),
    );
  }
}

