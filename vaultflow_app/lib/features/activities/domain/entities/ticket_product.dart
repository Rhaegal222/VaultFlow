import 'package:equatable/equatable.dart';

class TicketProduct extends Equatable {
  final int id;
  final String? description;
  final int? fk_marca;
  final int? fk_ticket;
  final String? model;
  final String? serialNumber;

  const TicketProduct(
      {required this.id,
      this.description,
      this.fk_marca,
      this.fk_ticket,
      this.model,
      this.serialNumber});

  @override
  List<Object?> get props =>
      [id, description, fk_marca, fk_ticket, model, serialNumber];
}
