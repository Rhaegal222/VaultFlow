// Permission Model - Data Layer
//
// Extends PermissionEntity and handles JSON serialization
// CRITICAL: Anti-Corruption Layer for Italian → English mapping

import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_status_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';

class PermissionModel extends Permission {
  const PermissionModel({
    required super.id,
    required super.activityId,
    required super.type,
    required super.status,
    super.description,
    required super.userId,
    super.userName,
    required super.createdAt,
    required super.isDirectCollaborator,
    super.activityStartDate,
    super.activityEndDate,
    super.activityDescription,
    super.attachmentPaths,
  });

  /// Creates PermissionModel from JSON (with Italian field normalization)
  /// Creates PermissionModel from JSON (with Italian field normalization)
  factory PermissionModel.fromJson(Map<String, dynamic> json) {
    // Extract nested activity metadata if present
    // The backend might return 'attivita' object directly or nested in 'meta'
    final activitaData = json['attivita'] as Map<String, dynamic>? ??
        json['meta'] as Map<String, dynamic>?;

    return PermissionModel(
      id: json['id'] as int,
      activityId:
          json['fk_attivita'] as int, // IT: fk_attivita → EN: activityId
      type: _normalizeType(
          json['fk_tipo'] as int?, json['tipo'] as Map<String, dynamic>?),
      status: _normalizeStatus(
          json['fk_stato'] as int?, json['stato'] as Map<String, dynamic>?),
      description:
          json['descrizione'] as String?, // IT: descrizione → EN: description
      userId: _extractUserId(activitaData) ?? json['fk_utente'] as int? ?? 0,
      userName: _extractUserName(activitaData),
      createdAt: _parseDate(json['created_at']) ?? DateTime.now(),
      isDirectCollaborator:
          _parseBool(json['is_direct_collaborator']) ?? false, // IT → EN
      activityStartDate: _extractStartDate(json, activitaData),
      activityEndDate: _extractEndDate(json, activitaData),
      activityDescription: activitaData?['descrizione'] as String?,
      attachmentPaths: _extractAttachmentPaths(json['allegati_permesso']),
    );
  }

  /// Converts PermissionModel to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'fk_attivita': activityId,
      'descrizione': description,
      'is_direct_collaborator': isDirectCollaborator ? 1 : 0,
      'fk_utente': userId,
      'created_at': createdAt.toIso8601String(),
      // Note: fk_tipo and fk_stato are not serialized back to IDs
      // because the mapping is handled by the backend/database IDs
      // which are not strictly 1:1 with the Enums in the client.
    };
  }

  // === Anti-Corruption Layer: Normalization Functions ===

  /// Normalizes permission type from Italian backend to English enum
  static PermissionType _normalizeType(
      int? typeId, Map<String, dynamic>? tipoObj) {
    // 1. Try to map from object description (most reliable)
    if (tipoObj != null) {
      final desc = (tipoObj['descrizione'] as String?)?.toLowerCase() ?? '';
      if (desc.contains('malattia') || desc.contains('illness')) {
        return PermissionType.illness;
      } else if (desc.contains('ferie') || desc.contains('vacation')) {
        return PermissionType.vacation;
      } else if (desc.contains('permesso') || desc.contains('hourly')) {
        return PermissionType.hourlyLeave;
      } else if (desc.contains('congedo') || desc.contains('leave')) {
        return PermissionType.leave;
      } else if (desc.contains('altro') || desc.contains('other')) {
        return PermissionType.other;
      }
    }

    // 2. Fallback to integer IDs
    if (typeId != null) {
      switch (typeId) {
        case 1:
          return PermissionType.illness; // 1 = Malattia
        case 2:
          return PermissionType.vacation; // 2 = Ferie
        case 3:
          return PermissionType.hourlyLeave; // 3 = Permesso
        case 4:
          return PermissionType.other; // 4 = Altro
        default:
          return PermissionType.other;
      }
    }

    return PermissionType.other;
  }

  /// Normalizes permission status from Italian backend to English enum
  static PermissionStatus _normalizeStatus(
      int? statusId, Map<String, dynamic>? statoObj) {
    // 1. Try to map from object description (most reliable)
    if (statoObj != null) {
      final desc = (statoObj['descrizione'] as String?)?.toLowerCase() ?? '';
      if (desc.contains('attesa') || desc.contains('pending')) {
        return PermissionStatus.pending;
      } else if (desc.contains('approvato') || desc.contains('approved')) {
        return PermissionStatus.approved;
      } else if (desc.contains('negato') ||
          desc.contains('rifiutato') ||
          desc.contains('rejected')) {
        return PermissionStatus.rejected;
      }
    }

    // 2. Fallback to integer IDs
    if (statusId != null) {
      switch (statusId) {
        case 1:
          return PermissionStatus.pending; // 1 = IN ATTESA
        case 2:
          return PermissionStatus.approved; // 2 = APPROVATO RESPONSABILE
        case 3:
          return PermissionStatus.approved; // 3 = APPROVATO AMMINISTRATORE
        case 4:
          return PermissionStatus.rejected; // 4 = NEGATO
        default:
          return PermissionStatus.pending;
      }
    }

    return PermissionStatus.pending;
  }

  /// Extracts user ID from meta activity
  static int? _extractUserId(Map<String, dynamic>? meta) {
    if (meta == null) return null;
    return meta['fk_utente'] as int?;
  }

  /// Extracts user name from meta activity
  static String? _extractUserName(Map<String, dynamic>? meta) {
    if (meta == null) return null;

    // Try to get from dipendente_permesso
    final dipendente = meta['dipendente_permesso'] as Map<String, dynamic>?;
    if (dipendente != null) {
      final nome = dipendente['nome'] as String?;
      final cognome = dipendente['cognome'] as String?;
      if (nome != null && cognome != null) {
        return '$nome $cognome';
      }
      if (nome != null) return nome;
      if (cognome != null) return cognome;
    }

    // Fallback keys
    return meta['utente_nome'] as String? ?? meta['user_name'] as String?;
  }

  /// Extracts start date from meta.pianificazione or json.start
  static DateTime? _extractStartDate(
      Map<String, dynamic> json, Map<String, dynamic>? meta) {
    // Priority: meta.pianificazione.start > json.start
    if (meta != null) {
      final pianificazione = meta['pianificazione'] as Map<String, dynamic>?;
      if (pianificazione != null) {
        final start = _parseDate(pianificazione['start']);
        if (start != null) return start;
      }
    }
    return _parseDate(json['start']);
  }

  /// Extracts end date from meta.pianificazione.end
  static DateTime? _extractEndDate(
      Map<String, dynamic> json, Map<String, dynamic>? meta) {
    if (meta != null) {
      final pianificazione = meta['pianificazione'] as Map<String, dynamic>?;
      if (pianificazione != null) {
        return _parseDate(pianificazione['end']);
      }
    }
    return null;
  }

  /// Parses date string to DateTime
  static DateTime? _parseDate(dynamic value) {
    if (value == null) return null;
    if (value is String) {
      try {
        return DateTime.parse(value);
      } catch (_) {
        return null;
      }
    }
    return null;
  }

  /// Parses bool from various formats (1/0, true/false, string)
  static bool? _parseBool(dynamic value) {
    if (value == null) return null;
    if (value is bool) return value;
    if (value is num) return value != 0;
    if (value is String) {
      final s = value.toLowerCase();
      return s == '1' || s == 'true';
    }
    return null;
  }

  /// Extracts attachment paths from allegati array
  static List<String> _extractAttachmentPaths(dynamic allegati) {
    if (allegati == null) return [];
    if (allegati is! List) return [];

    return allegati
        .whereType<Map<String, dynamic>>()
        .map((a) => a['path'] as String?)
        .where((path) => path != null)
        .cast<String>()
        .toList();
  }
}

