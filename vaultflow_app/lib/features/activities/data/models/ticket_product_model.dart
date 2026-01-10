import 'package:vaultflow_app/features/activities/domain/entities/ticket_product.dart';

class TicketProductModel extends TicketProduct {
  const TicketProductModel({
    required super.id,
    super.description,
    super.fk_marca,
    super.fk_ticket,
    super.model,
    super.serialNumber,
  });

  factory TicketProductModel.fromJson(Map<String, dynamic> json) {
    return TicketProductModel(
      id: json['id'],
      description: json['descrizione'],
      fk_marca: json['fk_marca'],
      fk_ticket: json['fk_ticket'],
      model: json['modello'],
      serialNumber: json['numero_serie'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'descrizione': description,
      'fk_marca': fk_marca,
      'fk_ticket': fk_ticket,
      'modello': model,
      'numero_serie': serialNumber,
    };
  }
}

