import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';

class Timestamp extends Equatable {
  final int id;
  final DateTime start;
  final DateTime? end;
  final TimestampType type;
  final String? note;
  final JustificationType? requiredJustification;

  const Timestamp({
    required this.id,
    required this.start,
    this.end,
    required this.type,
    this.note,
    this.requiredJustification,
  });

  @override
  List<Object?> get props => [
        id,
        start,
        end,
        type,
        note,
        requiredJustification,
      ];
}

enum TimestampType {
  work(1), // LAVORATIVO
  overtime(2), // STRAORDINARIO
  onCall(3), // REPERIBILITA'
  travel(4), // TRASFERTA
  other(99); // Fallback

  final int id;
  const TimestampType(this.id);

  /// API value for backend serialization (hardcoded strings per contract).
  String get apiValue {
    switch (this) {
      case TimestampType.work:
        return 'LAVORATIVO';
      case TimestampType.overtime:
        return 'STRAORDINARIO';
      case TimestampType.onCall:
        return 'REPERIBILITÀ';
      case TimestampType.travel:
        return 'TRASFERTA';
      case TimestampType.other:
        return 'ALTRO';
    }
  }

  static TimestampType fromString(String value) {
    if (value.isEmpty) return TimestampType.other;

    switch (value.toUpperCase()) {
      case 'LAVORATIVO':
        return TimestampType.work;
      case 'STRAORDINARIO':
        return TimestampType.overtime;
      case "REPERIBILITA'":
      case 'REPERIBILITA':
        return TimestampType.onCall;
      case 'TRASFERTA':
        return TimestampType.travel;
      default:
        return TimestampType.other;
    }
  }

  static TimestampType fromId(int id) {
    switch (id) {
      case 1:
        return TimestampType.work;
      case 2:
        return TimestampType.overtime;
      case 3:
        return TimestampType.onCall;
      case 4:
        return TimestampType.travel;
      default:
        return TimestampType.other;
    }
  }
}

