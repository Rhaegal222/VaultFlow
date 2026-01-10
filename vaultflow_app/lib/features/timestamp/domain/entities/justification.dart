import 'package:equatable/equatable.dart';

/// Type of justification required for a timestamp.
enum JustificationType {
  /// Justification for arriving late
  lateEntry('late_arrival', 'Ritardo'),

  /// Justification for leaving early
  earlyExit('early_exit', 'Uscita Anticipata');

  const JustificationType(this.value, this.displayName);

  final String value;
  final String displayName;

  static JustificationType fromValue(String value) {
    return JustificationType.values.firstWhere(
      (type) => type.value == value,
      orElse: () => JustificationType.lateEntry,
    );
  }
}

/// Domain entity representing a justification for a timestamp anomaly.
///
/// When an employee clocks in late or leaves early, they must provide
/// a justification explaining the reason for the anomaly.
class Justification extends Equatable {
  /// Unique identifier (null for new justifications)
  final int? id;

  /// ID of the timestamp this justification belongs to
  final int timestampId;

  /// Type of justification
  final JustificationType type;

  /// Reason provided by the employee
  final String reason;

  /// When the justification was created
  final DateTime createdAt;

  /// Whether this justification has been synced to the server
  final bool isSynced;

  const Justification({
    this.id,
    required this.timestampId,
    required this.type,
    required this.reason,
    required this.createdAt,
    this.isSynced = false,
  });

  @override
  List<Object?> get props => [
        id,
        timestampId,
        type,
        reason,
        createdAt,
        isSynced,
      ];

  Justification copyWith({
    int? id,
    int? timestampId,
    JustificationType? type,
    String? reason,
    DateTime? createdAt,
    bool? isSynced,
  }) {
    return Justification(
      id: id ?? this.id,
      timestampId: timestampId ?? this.timestampId,
      type: type ?? this.type,
      reason: reason ?? this.reason,
      createdAt: createdAt ?? this.createdAt,
      isSynced: isSynced ?? this.isSynced,
    );
  }
}
