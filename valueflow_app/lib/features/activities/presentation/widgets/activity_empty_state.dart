// lib/features/activities/presentation/widgets/attivita_empty_state.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow/common/widgets/controls/controls.dart';

/// Empty state personalizzato per attività
class AttivitaEmptyState extends StatelessWidget {
  final bool hasActiveFilters;
  final VoidCallback? onClearFilters;
  final VoidCallback? onCreateNew;

  const AttivitaEmptyState({
    super.key,
    this.hasActiveFilters = false,
    this.onClearFilters,
    this.onCreateNew,
  });

  @override
  Widget build(BuildContext context) {
    if (hasActiveFilters) {
      return EmptyStateControl(
        icon: PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light),
        title: 'Nessuna attività trovata',
        message: 'Prova a modificare i filtri di ricerca',
        actionLabel: 'Rimuovi filtri',
        onAction: onClearFilters,
      );
    }

    return EmptyStateControl(
      icon: PhosphorIcons.listChecks(PhosphorIconsStyle.light),
      title: 'Nessuna attività',
      message: 'Non ci sono attività programmate per il periodo selezionato',
      actionLabel: onCreateNew != null ? 'Crea nuova attività' : null,
      onAction: onCreateNew,
    );
  }
}
