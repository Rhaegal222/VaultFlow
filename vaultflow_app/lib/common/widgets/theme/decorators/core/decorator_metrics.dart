// lib/core/ui/style/decorators/decorator_metrics.dart
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'decorator_notifier.dart';

/// Fornisce accesso centralizzato a valori chiave del decoratore attuale.
/// Serve per evitare di "indovinare" borderRadius o colori a mano.
class DecoratorMetrics {
  final double borderRadius;
  final Color outlineColor;
  final double outlineWidth;
  final Color surfaceColor;
  final EdgeInsets contentPadding;

  const DecoratorMetrics({
    required this.borderRadius,
    required this.outlineColor,
    required this.outlineWidth,
    required this.surfaceColor,
    required this.contentPadding,
  });

  /// Recupera il `DecoratorMetrics` dal contesto corrente.
  static DecoratorMetrics of(BuildContext context) {
    final notifier = context.watch<DecoratorNotifier>();
    final current = notifier.current;
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return DecoratorMetrics(
      borderRadius: current?.borderRadius ?? 12,
      outlineColor: current?.outlineColor ?? cs.outline,
      outlineWidth: current?.outlineWidth ?? 1.5,
      surfaceColor: current?.surfaceColor ?? cs.surface,
      contentPadding: current?.contentPadding ??
          const EdgeInsets.all(16), // fallback sensato
    );
  }
}
