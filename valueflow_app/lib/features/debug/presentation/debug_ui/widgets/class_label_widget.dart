import 'package:flutter/material.dart';

/// Un widget che mostra un'etichetta di testo sopra un widget figlio (`child`).
///
/// Utile per raggruppare visivamente un controllo con il nome della sua classe
/// o una descrizione, come in una pagina di debug.
class ClassLabelWidget extends StatelessWidget {
  /// Il testo da mostrare come etichetta.
  final String className;

  /// Il widget da mostrare sotto l'etichetta.
  final Widget child;

  const ClassLabelWidget({
    super.key,
    required this.className,
    required this.child,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Spaziatura sopra l'etichetta

        // L'etichetta di testo
        Text(
          className,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: cs.onSurfaceVariant,
            letterSpacing: 0.3,
          ),
        ),

        // Spaziatura tra etichetta e contenuto
        const SizedBox(height: 8),

        // Il widget figlio
        child,
      ],
    );
  }
}
