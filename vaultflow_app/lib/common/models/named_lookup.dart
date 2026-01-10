import 'package:equatable/equatable.dart';

class NamedLookup extends Equatable {
  final int id;
  final String name;
  final String description;
  final String? colore;

  const NamedLookup({
    required this.id,
    required this.name,
    required this.description,
    this.colore,
  });

  factory NamedLookup.fromJson(Map<String, dynamic> json) {
    return NamedLookup(
      id: json['id'] as int,
      name: json['nome'] as String,
      description: json['descrizione'] as String,
      colore: json['colore'] as String?,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'nome': name,
      'descrizione': description,
      'colore': colore,
    };
  }

  @override
  List<Object?> get props => [id, name, description, colore];
}
