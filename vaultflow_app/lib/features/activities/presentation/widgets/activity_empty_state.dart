// lib/features/activities/presentation/widgets/attivita_empty_state.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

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
        title: context.l10n.activities_noActivitiesFound,
        message: context.l10n.activities_emptyFilterMessage,
        actionLabel: context.l10n.activities_resetFilters,
        onAction: onClearFilters,
      );
    }

    return EmptyStateControl(
      icon: PhosphorIcons.listChecks(PhosphorIconsStyle.light),
      title: context.l10n.activities_noActivitiesTitle,
      message: context.l10n.activities_noActivitiesMessage,
      actionLabel:
          onCreateNew != null ? context.l10n.activities_createNew : null,
      onAction: onCreateNew,
    );
  }
}

