import 'package:vaultflow_app/features/activities/domain/entities/planning.dart';

class PlanningModel extends Planning {
  const PlanningModel({
    required super.id,
    required super.start,
    required super.end,
    required super.allDay,
  });

  factory PlanningModel.fromJson(Map<String, dynamic> json) {
    return PlanningModel(
      id: json['id'],
      start:
          DateTime.tryParse(json['start']?.toString() ?? '') ?? DateTime.now(),
      end: DateTime.tryParse(json['end']?.toString() ?? '') ?? DateTime.now(),
      allDay: json['allDay'] ?? false,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'start': start.toIso8601String(),
      'end': end.toIso8601String(),
      'allDay': allDay,
    };
  }
}

