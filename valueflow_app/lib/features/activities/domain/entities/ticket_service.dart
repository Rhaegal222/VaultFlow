import 'package:equatable/equatable.dart';

class TicketService extends Equatable {
  final int id;
  final String description;

  const TicketService({
    required this.id,
    required this.description,
  });

  @override
  List<Object?> get props => [id, description];
}
