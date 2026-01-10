import 'package:equatable/equatable.dart';

class TicketProductBrand extends Equatable {
  final int id;
  final String? description;

  const TicketProductBrand({
    required this.id,
    this.description,
  });

  @override
  List<Object?> get props => [
        id,
        description,
      ];
}
