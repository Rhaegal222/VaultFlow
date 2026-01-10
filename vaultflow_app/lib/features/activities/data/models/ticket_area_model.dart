import 'package:vaultflow_app/features/activities/domain/entities/ticket_area.dart';

class TicketAreaModel extends TicketArea {
  const TicketAreaModel({
    required super.id,
    required super.description,
  });

  factory TicketAreaModel.fromJson(Map<String, dynamic> json) {
    return TicketAreaModel(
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

