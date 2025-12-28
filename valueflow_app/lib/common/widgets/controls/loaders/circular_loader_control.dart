// lib/core/ui/controls/loaders/circular_loader_control.dart

import 'package:flutter/material.dart';

enum CircularLoaderSize { small, medium, large }

class CircularLoaderControl extends StatelessWidget {
  final double? value; // null = indeterminate
  final CircularLoaderSize size;
  final double? strokeWidth;
  final Color? color;
  final Color? backgroundColor;

  const CircularLoaderControl({
    super.key,
    this.value,
    this.size = CircularLoaderSize.medium,
    this.strokeWidth,
    this.color,
    this.backgroundColor,
  });

  const CircularLoaderControl.indeterminate({
    super.key,
    this.size = CircularLoaderSize.medium,
    this.strokeWidth,
    this.color,
    this.backgroundColor,
  }) : value = null;

  const CircularLoaderControl.determinate({
    super.key,
    required double this.value,
    this.size = CircularLoaderSize.medium,
    this.strokeWidth,
    this.color,
    this.backgroundColor,
  });

  double get _dimension {
    switch (size) {
      case CircularLoaderSize.small:
        return 24;
      case CircularLoaderSize.medium:
        return 40;
      case CircularLoaderSize.large:
        return 56;
    }
  }

  double get _defaultStrokeWidth {
    switch (size) {
      case CircularLoaderSize.small:
        return 2.5;
      case CircularLoaderSize.medium:
        return 4.0;
      case CircularLoaderSize.large:
        return 5.0;
    }
  }

  @override
  Widget build(BuildContext context) {
    final cs = Theme.of(context).colorScheme;

    return SizedBox(
      width: _dimension,
      height: _dimension,
      child: CircularProgressIndicator(
        value: value,
        strokeWidth: strokeWidth ?? _defaultStrokeWidth,
        color: color ?? cs.primary,
        backgroundColor:
            backgroundColor ?? cs.onSurface.withValues(alpha: 0.12),
      ),
    );
  }
}
