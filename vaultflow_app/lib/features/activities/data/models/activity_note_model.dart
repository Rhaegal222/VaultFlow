import 'package:vaultflow_app/features/activities/domain/entities/activity_note.dart';

class ActivityNoteModel extends ActivityNote {
  const ActivityNoteModel({
    super.id,
    required super.description,
    required super.date,
  });

  factory ActivityNoteModel.fromJson(Map<String, dynamic> json) {
    return ActivityNoteModel(
      id: json['id'],
      description: json['descrizione'] ?? '',
      date: json['data'] ?? '',
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'descrizione': description,
      'data': date,
    };
  }
}

