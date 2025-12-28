// lib/core/ui/controls/loaders/linear_loader_control.dart

import 'package:flutter/material.dart';

enum LinearLoaderThickness { thin, normal, thick }

class LinearLoaderControl extends StatelessWidget {
  final double? value; // null = indeterminate
  final LinearLoaderThickness thickness;
  final Color? color;
  final Color? backgroundColor;

  /// Label sotto la barra, allineata a sinistra.
  final String? leftLabel;

  /// Label sotto la barra, allineata a destra.
  final String? rightLabel;

  const LinearLoaderControl({
    super.key,
    this.value,
    this.thickness = LinearLoaderThickness.normal,
    this.color,
    this.backgroundColor,
    this.leftLabel,
    this.rightLabel,
  });

  const LinearLoaderControl.indeterminate({
    super.key,
    this.thickness = LinearLoaderThickness.normal,
    this.color,
    this.backgroundColor,
    this.leftLabel,
    this.rightLabel,
  }) : value = null;

  const LinearLoaderControl.determinate({
    super.key,
    required double this.value,
    this.thickness = LinearLoaderThickness.normal,
    this.color,
    this.backgroundColor,
    this.leftLabel,
    this.rightLabel,
  });

  double get _height {
    switch (thickness) {
      case LinearLoaderThickness.thin:
        return 6;
      case LinearLoaderThickness.normal:
        return 8;
      case LinearLoaderThickness.thick:
        return 12;
    }
  }

  @override
  Widget build(BuildContext context) {
    final cs = Theme.of(context).colorScheme;
    final tt = Theme.of(context).textTheme;

    final bar = ClipRRect(
      borderRadius: BorderRadius.circular(
          thickness == LinearLoaderThickness.thick ? 6 : 4),
      child: SizedBox(
        height: _height,
        child: LinearProgressIndicator(
          value: value,
          color: color ?? cs.primary,
          backgroundColor:
              backgroundColor ?? cs.onSurface.withValues(alpha: 0.12),
        ),
      ),
    );

    final hasLabels = leftLabel != null || rightLabel != null;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        bar,
        if (hasLabels) ...[
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              if (leftLabel != null)
                Text(
                  leftLabel!,
                  style: tt.bodySmall?.copyWith(
                    color: cs.onSurfaceVariant,
                  ),
                )
              else
                const SizedBox.shrink(),
              if (rightLabel != null)
                Text(
                  rightLabel!,
                  style: tt.bodySmall?.copyWith(
                    color: cs.onSurfaceVariant,
                  ),
                )
              else
                const SizedBox.shrink(),
            ],
          ),
        ],
      ],
    );
  }
}
