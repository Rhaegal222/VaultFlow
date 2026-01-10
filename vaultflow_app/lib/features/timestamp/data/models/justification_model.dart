import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';

/// Data model for Justification entity.
///
/// Extends the domain Justification entity and adds serialization capabilities
/// for API communication and local storage.
class JustificationModel extends Justification {
  const JustificationModel({
    super.id,
    required super.timestampId,
    required super.type,
    required super.reason,
    required super.createdAt,
    super.isSynced,
  });

  /// Create from JSON (API response)
  factory JustificationModel.fromJson(Map<String, dynamic> json) {
    return JustificationModel(
      id: json['id'] as int?,
      timestampId: json['timestamp_id'] as int? ?? json['fk_timestamp'] as int,
      type: JustificationType.fromValue(
          json['type'] as String? ?? json['tipo'] as String),
      reason: json['reason'] as String? ?? json['motivo'] as String? ?? '',
      createdAt: _parseDateTime(json['created_at'] ?? json['data_creazione']),
      isSynced: json['is_synced'] as bool? ?? true,
    );
  }

  /// Convert to JSON for API requests
  Map<String, dynamic> toJson() {
    return {
      if (id != null) 'id': id,
      'timestamp_id': timestampId,
      'type': type.value,
      'reason': reason,
      'created_at': createdAt.toIso8601String(),
      'is_synced': isSynced,
    };
  }

  /// Convert to domain entity
  Justification toDomain() {
    return Justification(
      id: id,
      timestampId: timestampId,
      type: type,
      reason: reason,
      createdAt: createdAt,
      isSynced: isSynced,
    );
  }

  /// Tolerant date parser
  static DateTime _parseDateTime(dynamic value) {
    if (value == null) return DateTime.now();
    if (value is DateTime) return value;

    if (value is int) {
      return DateTime.fromMillisecondsSinceEpoch(
        value > 2000000000 ? value : value * 1000,
        isUtc: true,
      ).toLocal();
    }

    if (value is String) {
      return DateTime.tryParse(value.trim())?.toLocal() ?? DateTime.now();
    }

    return DateTime.now();
  }
}

