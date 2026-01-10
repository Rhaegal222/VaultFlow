// lib/core/ui/style/colors/permission_colors.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_status_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// Colori e icone per tipi e stati dei permessi.
final class PermissionProperties {
  PermissionProperties._();

  // Tipi (Italian)
  static const Color malattia = Color(0xFFE74C3C);
  static const Color ferie = Color(0xFF3498DB);
  static const Color permesso = Color(0xFFF39C12);
  static const Color altro = Color(0xFF9B59B6);

  // English aliases
  static const Color illness = malattia;
  static const Color vacation = ferie;
  static const Color leave = permesso;
  static const Color hourlyLeave = permesso;
  static const Color other = altro;

  // Stati
  static const Color pendente = Color(0xFFF39C12);
  static const Color approvato = Color(0xFF27AE60);
  static const Color rifiutato = Color(0xFFE74C3C);

  /// Mappa tipo → colore
  static const Map<PermissionType, Color> typeColors = {
    PermissionType.illness: malattia,
    PermissionType.vacation: ferie,
    PermissionType.leave: permesso,
    PermissionType.other: altro,
  };

  /// Mappa stato → colore
  static const Map<PermissionStatus, Color> statusColors = {
    PermissionStatus.pending: pendente,
    PermissionStatus.approved: approvato,
    PermissionStatus.rejected: rifiutato,
  };

  /// Mappa tipo → icona
  static Map<PermissionType, IconData> get typeIcon => {
        PermissionType.illness:
            PhosphorIcons.firstAidKit(PhosphorIconsStyle.light),
        PermissionType.vacation:
            PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
        PermissionType.leave: PhosphorIcons.clock(PhosphorIconsStyle.light),
        PermissionType.other:
            PhosphorIcons.plusCircle(PhosphorIconsStyle.light),
      };

  /// Colore per tipo.
  static Color getColorForType(PermissionType type) {
    return typeColors[type] ?? Colors.grey;
  }

  /// Colore per stato.
  static Color getColorForStatus(PermissionStatus status) {
    if (status == PermissionStatus.approved) return Colors.green;
    if (status == PermissionStatus.pending) {
      return Colors.orange;
    }
    if (status == PermissionStatus.rejected) {
      return Colors.red;
    }
    return Colors.grey;
  }

  /// Icona per tipo.
  static IconData getIconForType(PermissionType type) {
    return typeIcon[type] ?? PhosphorIcons.question(PhosphorIconsStyle.light);
  }
}

