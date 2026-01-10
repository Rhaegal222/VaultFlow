import 'package:equatable/equatable.dart';

class JobTypeModel extends Equatable {
  final int id;
  final String? description;
  final int? sectorId;
  final SectorModel? sector;

  const JobTypeModel({
    required this.id,
    this.description,
    this.sectorId,
    this.sector,
  });

  factory JobTypeModel.fromJson(Map<String, dynamic> json) {
    return JobTypeModel(
      id: json['id'] as int,
      description: json['descrizione'] as String?,
      sectorId: json['fk_settore'] as int?,
      sector: json['settore'] != null
          ? SectorModel.fromJson(json['settore'])
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'descrizione': description,
      'fk_settore': sectorId,
      'settore': sector?.toJson(),
    };
  }

  @override
  List<Object?> get props => [id, description, sectorId, sector];
}

class SectorModel extends Equatable {
  final int id;
  final String? type;
  final double? costMarkup;
  final String? color;

  const SectorModel({
    required this.id,
    this.type,
    this.costMarkup,
    this.color,
  });

  factory SectorModel.fromJson(Map<String, dynamic> json) {
    return SectorModel(
      id: json['id'] as int,
      type: json['tipo'] as String?,
      costMarkup: (json['rincaro_per_costi'] as num?)?.toDouble(),
      color: json['colore'] as String?,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'tipo': type,
      'rincaro_per_costi': costMarkup,
      'colore': color,
    };
  }

  @override
  List<Object?> get props => [id, type, costMarkup, color];
}
