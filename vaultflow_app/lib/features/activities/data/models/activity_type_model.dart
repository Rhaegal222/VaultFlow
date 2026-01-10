import 'package:vaultflow_app/features/activities/domain/entities/activity_type.dart';

class ActivityTypeModel extends ActivityType {
  const ActivityTypeModel({
    required super.id,
    required super.description,
  });

  factory ActivityTypeModel.fromJson(Map<String, dynamic> json) {
    return ActivityTypeModel(
      id: json['id'],
      description: json['descrizione'] ?? '',
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'descrizione': description,
    };
  }
}

