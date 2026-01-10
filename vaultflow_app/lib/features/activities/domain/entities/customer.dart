import 'package:equatable/equatable.dart';

class Customer extends Equatable {
  final int id;
  final String name;
  final String? vatNumber;

  const Customer({
    required this.id,
    required this.name,
    this.vatNumber,
  });

  @override
  List<Object?> get props => [id, name, vatNumber];
}
