// lib/core/ui/navigation/navbar/nav_bar_item.dart
import 'package:flutter/material.dart';

class NavBarItem {
  final IconData icon;
  final IconData? activeIcon; // Icon shown when selected (fill variant)
  final String label;
  final String route;
  final bool disabled;

  const NavBarItem({
    required this.icon,
    this.activeIcon,
    required this.label,
    required this.route,
    this.disabled = false,
  });

  /// Returns activeIcon if available, otherwise falls back to icon
  IconData get selectedIcon => activeIcon ?? icon;

  NavBarItem copyWith({
    IconData? icon,
    IconData? activeIcon,
    String? label,
    String? route,
    bool? disabled,
  }) {
    return NavBarItem(
      icon: icon ?? this.icon,
      activeIcon: activeIcon ?? this.activeIcon,
      label: label ?? this.label,
      route: route ?? this.route,
      disabled: disabled ?? this.disabled,
    );
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;

    return other is NavBarItem &&
        other.runtimeType == runtimeType &&
        other.icon == icon &&
        other.activeIcon == activeIcon &&
        other.label == label &&
        other.route == route &&
        other.disabled == disabled;
  }

  @override
  int get hashCode {
    return Object.hash(
      icon,
      activeIcon,
      label,
      route,
      disabled,
    );
  }
}
