// GENERATED (manual override) — keep this file in /extensions/
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/decorator_notifier.dart';
import '../core/decorator_base.dart';

/// Estensioni per applicare dinamicamente il decoratore corrente
/// senza alterare i vincoli del child.
extension DynamicDecoratorExtensions on Widget {
  /// Applica il decoratore corrente.
  /// Se [tightMaxHeight] è valorizzato, il risultato viene *riconfinato*
  /// in quel max height (utile per bottom bars).
  /// Se [borderRadius] è specificato, sovrascrive il borderRadius del decoratore.
  Widget applyCurrentDecorator(BuildContext context,
      {double? tightMaxHeight,
      EdgeInsets? padding,
      double? borderRadius,
      Border? border}) {
    return Consumer<DecoratorNotifier>(
      builder: (ctx, notifier, _) {
        final current = notifier.current;

        // 1) Se borderRadius è specificato e c'è un decoratore,
        //    crea una copia con il borderRadius modificato
        DecoratorConfigBase? decoratorToApply = current;
        if (borderRadius != null && current != null) {
          // Usa copyWith per modificare il borderRadius del decoratore
          // Tutti i decoratori supportano copyWith con borderRadius
          try {
            final copy = (current as dynamic).copyWith(
              borderRadius: borderRadius,
            );
            decoratorToApply = copy as DecoratorConfigBase;
          } catch (e) {
            // Se copyWith non funziona, usa il decoratore originale
            decoratorToApply = current;
          }
        }

        // 2) Applica il decoratore (modificato o originale)
        Widget out = decoratorToApply?.applyTo(this) ?? this;

        // 3) Applica bordi se specificati
        if (border != null) {
          out = Container(
            decoration: BoxDecoration(
              border: border,
              borderRadius: borderRadius != null
                  ? BorderRadius.circular(borderRadius)
                  : null,
            ),
            child: out,
          );
        }

        // 4) Importantissimo: preserva le dimensioni del child e,
        //    opzionalmente, impone un maxHeight.
        if (tightMaxHeight != null) {
          out = ConstrainedBox(
            constraints: BoxConstraints(maxHeight: tightMaxHeight),
            child: Align(
              // non espandere: il wrapper rimane “aderente” al child
              alignment: Alignment.bottomCenter,
              heightFactor: 1,
              child: out,
            ),
          );
          if (padding != null) {
            out = Container(
              padding: padding,
              child: out,
            );
          }
        } else {
          // anche senza maxHeight, evitiamo che il decoratore “riempi”
          // i vincoli massimi se usa Stack/Positioned.fill
          out = Align(
            alignment: Alignment.bottomCenter,
            heightFactor: 1,
            child: out,
          );
        }

        return out;
      },
    );
  }
}
