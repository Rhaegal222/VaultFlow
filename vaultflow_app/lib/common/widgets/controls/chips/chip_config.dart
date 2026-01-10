import 'package:flutter/material.dart';

/// Configuration for a filter option (alternative to FilterOption)
@immutable
class FilterChipOption<T> {
  final String label;
  final T value;
  final IconData? icon;
  final Color? color;

  const FilterChipOption({
    required this.label,
    required this.value,
    this.icon,
    this.color,
  });
}

/// Configuration for an input chip
@immutable
class InputChipConfig {
  final String label;
  final Widget? avatar;
  final VoidCallback? onTap;
  final VoidCallback? onDelete;
  final Color? color;

  const InputChipConfig({
    required this.label,
    this.avatar,
    this.onTap,
    this.onDelete,
    this.color,
  });
}
