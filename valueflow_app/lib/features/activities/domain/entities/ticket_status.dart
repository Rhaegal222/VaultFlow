import 'package:equatable/equatable.dart';

class TicketStatus extends Equatable {
  final int id;
  final String description;

  const TicketStatus({
    required this.id,
    required this.description,
  });

  @override
  List<Object?> get props => [id, description];
}
