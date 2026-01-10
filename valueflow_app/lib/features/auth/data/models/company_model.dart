import 'package:equatable/equatable.dart';

class CompanyModel extends Equatable {
  final int id;
  final String ragioneSociale;
  final String? colore;
  final bool consorziata;
  final bool consorzio;
  final bool esterna;

  const CompanyModel({
    required this.id,
    required this.ragioneSociale,
    this.colore,
    this.consorziata = false,
    this.consorzio = false,
    this.esterna = false,
  });

  String get description => ragioneSociale;

  factory CompanyModel.fromJson(Map<String, dynamic> json) {
    return CompanyModel(
      id: json['id'] as int,
      ragioneSociale: json['RagioneSociale'] as String,
      colore: json['colore'] as String?,
      consorziata: (json['consorziata'] as int?) == 1,
      consorzio: (json['consorzio'] as int?) == 1,
      esterna: (json['esterna'] as int?) == 1 || json['esterna'] == true,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'RagioneSociale': ragioneSociale,
      'colore': colore,
      'consorziata': consorziata ? 1 : 0,
      'consorzio': consorzio ? 1 : 0,
      'esterna': esterna ? 1 : 0,
    };
  }

  @override
  List<Object?> get props =>
      [id, ragioneSociale, colore, consorziata, consorzio, esterna];
}
