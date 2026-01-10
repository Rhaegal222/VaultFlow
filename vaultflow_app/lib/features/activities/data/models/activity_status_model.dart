import 'package:vaultflow_app/features/activities/domain/entities/activity_status.dart';

class ActivityStatusModel extends ActivityStatus {
  const ActivityStatusModel({
    required super.id,
    required super.description,
  });

  factory ActivityStatusModel.fromJson(Map<String, dynamic> json) {
    return ActivityStatusModel(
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

