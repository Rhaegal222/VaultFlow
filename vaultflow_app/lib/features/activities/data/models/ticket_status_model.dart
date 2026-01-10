import 'package:vaultflow_app/features/activities/domain/entities/ticket_status.dart';

class TicketStatusModel extends TicketStatus {
  const TicketStatusModel({
    required super.id,
    required super.description,
  });

  factory TicketStatusModel.fromJson(Map<String, dynamic> json) {
    return TicketStatusModel(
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

