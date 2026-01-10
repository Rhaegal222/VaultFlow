import 'package:vaultflow_app/features/activities/domain/entities/ticket_service.dart';

class TicketServiceModel extends TicketService {
  const TicketServiceModel({
    required super.id,
    required super.description,
  });

  factory TicketServiceModel.fromJson(Map<String, dynamic> json) {
    return TicketServiceModel(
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

