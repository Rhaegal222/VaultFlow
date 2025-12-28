import 'package:equatable/equatable.dart';

class Lookup extends Equatable {
  final int id;
  final String description;

  const Lookup({
    required this.id,
    required this.description,
  });

  factory Lookup.fromJson(Map<String, dynamic> json) {
    return Lookup(
      id: json['id'] as int,
      description: json['descrizione'] as String? ?? '',
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'descrizione': description,
    };
  }

  @override
  List<Object?> get props => [id, description];
}
