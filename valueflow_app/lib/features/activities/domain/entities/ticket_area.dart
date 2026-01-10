import 'package:equatable/equatable.dart';

class TicketArea extends Equatable {
  final int id;
  final String description;

  const TicketArea({
    required this.id,
    required this.description,
  });

  @override
  List<Object?> get props => [id, description];
}
