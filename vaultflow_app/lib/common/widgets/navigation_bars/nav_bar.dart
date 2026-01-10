// lib/app/presentation/navigation/nav_bar.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_item.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_style.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_constants.dart';

abstract class NavBar extends StatefulWidget {
  final List<NavBarItem> items;
  final String currentRoute;
  final void Function(String route) onTapRoute;
  final NavBarStyle style;
  final EdgeInsets? padding;
  final EdgeInsets? margin;

  /// Optional filter for items (e.g., permission-based filtering).
  /// If null, all items are displayed.
  final List<NavBarItem> Function(List<NavBarItem> items)? itemFilter;

  const NavBar({
    super.key,
    required this.items,
    required this.currentRoute,
    required this.onTapRoute,
    this.style = NavBarStyle.standard,
    this.padding = NavConstants.defaultPadding,
    this.margin,
    this.itemFilter,
  });
}

abstract class NavBarState<T extends NavBar> extends State<T>
    with TickerProviderStateMixin {
  List<NavBarItem> get effectiveItems {
    if (widget.items.isEmpty) return const <NavBarItem>[];

    // Apply filter if provided, otherwise return all items
    return widget.itemFilter?.call(widget.items) ?? widget.items;
  }

  bool isRouteSelected(NavBarItem item) {
    final curr = widget.currentRoute;
    return curr == item.route || curr.startsWith(item.route);
  }

  @protected
  void onTapItem(NavBarItem item) {
    if (!item.disabled) widget.onTapRoute(item.route);
  }

  @protected
  Widget buildStandard(BuildContext context);

  @protected
  Widget buildPill(BuildContext context);

  @protected
  Widget buildPillWithDot(BuildContext context);

  @override
  Widget build(BuildContext context) {
    switch (widget.style) {
      case NavBarStyle.standard:
        return buildStandard(context);
      case NavBarStyle.pill:
        return buildPill(context);
      case NavBarStyle.pillWithDot:
        return buildPillWithDot(context);
      case NavBarStyle.attached:
        return buildStandard(context);
    }
  }
}

