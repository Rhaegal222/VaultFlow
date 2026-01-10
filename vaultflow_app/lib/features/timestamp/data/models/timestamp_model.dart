import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';

/// Data model for Timestamp entity.
///
/// Extends the domain Timestamp entity and adds serialization capabilities
/// for API communication. Maps legacy Timestamp model to clean architecture.
class TimestampModel extends Timestamp {
  const TimestampModel({
    required super.id,
    required super.start,
    super.end,
    required super.type,
    super.note,
    super.requiredJustification,
  });

  /// Create from JSON (API response)
  ///
  /// Server returns Timestamp format:
  /// {
  ///   "id": 123,
  ///   "start": "2024-01-20T08:00:00",
  ///   "end": "2024-01-20T17:00:00",
  ///   "tipo": {"id": 1, "description": "LAVORATIVO"},
  ///   "giustificazione": "ritardo" | "anticipo" | null
  /// }
  factory TimestampModel.fromJson(Map<String, dynamic> json) {
    // Parse start time
    final DateTime start = _parseDateTime(json['start']);

    // Parse end time (can be same as start for active timestamps)
    DateTime? end = json['end'] != null ? _parseDateTime(json['end']) : null;
    if (end != null && start.isAtSameMomentAs(end)) {
      end = null;
    }

    // Parse type
    final tipoJson = json['tipo'] as Map<String, dynamic>?;
    TimestampType type;
    if (tipoJson != null && tipoJson['id'] != null) {
      type = TimestampType.fromId(tipoJson['id'] as int);
    } else {
      final String tipoDescription =
          tipoJson?['description'] as String? ?? 'ALTRO';
      type = TimestampType.fromString(tipoDescription);
    }

    // Parse justification
    final String? justificationStr = json['giustificazione'] as String?;
    JustificationType? requiredJustification;
    if (justificationStr != null) {
      if (justificationStr.toLowerCase() == 'ritardo') {
        requiredJustification = JustificationType.lateEntry;
      } else if (justificationStr.toLowerCase() == 'anticipo') {
        requiredJustification = JustificationType.earlyExit;
      }
    }

    return TimestampModel(
      id: json['id'] as int,
      start: start,
      end: end,
      type: type,
      note: json['note'] as String?,
      requiredJustification: requiredJustification,
    );
  }

  /// Convert to JSON for API requests
  Map<String, dynamic> toJson() {
    String? justificationStr;
    if (requiredJustification == JustificationType.lateEntry) {
      justificationStr = 'ritardo';
    } else if (requiredJustification == JustificationType.earlyExit) {
      justificationStr = 'anticipo';
    }

    return {
      'id': id,
      'start': start.toIso8601String(),
      'end': end?.toIso8601String(),
      'tipo': {
        'id': type.id,
        'description': type.apiValue,
      },
      'note': note,
      'giustificazione': justificationStr,
    };
  }

  /// Convert to domain entity
  Timestamp toDomain() {
    return Timestamp(
      id: id,
      start: start,
      end: end,
      type: type,
      note: note,
      requiredJustification: requiredJustification,
    );
  }

  /// Parse DateTime from various formats
  static DateTime _parseDateTime(dynamic value) {
    if (value == null) return DateTime.now();
    if (value is DateTime) return value;

    if (value is String) {
      final s = value.trim();
      // ISO 8601 format
      if (s.contains('T')) {
        return DateTime.tryParse(s)?.toLocal() ?? DateTime.now();
      }
      // 'yyyy-MM-dd HH:mm:ss' format
      try {
        final parts = s.split(' ');
        if (parts.length == 2) {
          final dateParts = parts[0].split('-').map(int.parse).toList();
          final timeParts = parts[1].split(':').map(int.parse).toList();
          return DateTime(
            dateParts[0],
            dateParts[1],
            dateParts[2],
            timeParts[0],
            timeParts[1],
            timeParts.length > 2 ? timeParts[2] : 0,
          );
        }
      } catch (_) {
        // Fallback to generic parse
      }
      return DateTime.tryParse(s) ?? DateTime.now();
    }

    return DateTime.now();
  }
}

