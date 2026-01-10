import 'package:vaultflow_app/features/auth/domain/entities/work_schedule.dart';

class WorkScheduleModel extends WorkSchedule {
  const WorkScheduleModel({
    required super.id,
    required super.start,
    required super.end,
    super.preposto,
  });

  factory WorkScheduleModel.fromJson(Map<String, dynamic> json) {
    return WorkScheduleModel(
      id: json['id'] as int,
      start: json['start'] as String,
      end: json['end'] as String,
      preposto: json['preposto'] == 1 || json['preposto'] == true,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'start': start,
      'end': end,
      'preposto': preposto,
    };
  }
}

