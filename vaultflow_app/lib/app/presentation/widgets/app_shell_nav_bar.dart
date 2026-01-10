import 'package:flutter/material.dart';
import 'dart:math' as math;
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_item.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_style.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/skins/attached_nav_bar.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/skins/rounded_nav_bar.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart'
    as domain;

class AppShellNavBar extends StatelessWidget {
  final List<NavBarItem> items;
  final String currentRoute;
  final void Function(String) onTapRoute;
  final domain.NavigationBarStyle domainStyle;

  const AppShellNavBar({
    super.key,
    required this.items,
    required this.currentRoute,
    required this.onTapRoute,
    required this.domainStyle,
  });

  NavBarStyle _mapDomainStyle(domain.NavigationBarStyle style) {
    switch (style) {
      case domain.NavigationBarStyle.standard:
        return NavBarStyle.standard;
      case domain.NavigationBarStyle.rounded:
        return NavBarStyle.pill;
      case domain.NavigationBarStyle.dot:
        return NavBarStyle.pillWithDot;
      case domain.NavigationBarStyle.attached:
        return NavBarStyle.attached;
    }
  }

  @override
  Widget build(BuildContext context) {
    final style = _mapDomainStyle(domainStyle);

    // Determine margin based on domain style
    // Attached style has zero margins for squared, edge-to-edge appearance
    final safeBottom = MediaQuery.of(context).padding.bottom;
    // Use the larger of 16 or safeBottom to ensure:
    // 1. On iPhone X+: We use safeBottom (approx 34), avoiding extra 16px gap (total 34 vs 50).
    // 2. On Old Android: We use 16 (since safeBottom is 0), preserving floating look.
    final bottomMargin = math.max(16.0, safeBottom);

    final margin = domainStyle == domain.NavigationBarStyle.attached
        ? EdgeInsets.zero
        : EdgeInsets.only(bottom: bottomMargin, left: 16, right: 16);

    if (style == NavBarStyle.attached) {
      return AttachedNavBar(
        items: items,
        currentRoute: currentRoute,
        onTapRoute: onTapRoute,
        margin: margin,
        style: style,
      );
    }

    return RoundedNavBar(
      items: items,
      currentRoute: currentRoute,
      onTapRoute: onTapRoute,
      margin: margin,
      style: style,
    );
  }
}

