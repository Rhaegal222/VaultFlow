import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/common/models/lookup.dart';
import 'package:vaultflow_app/features/activities/domain/entities/vehicle.dart';

class VehicleModel extends Vehicle {
  final String? kilometers;
  final String? notes;
  final int? vehicleNumber;
  final DateTime? registrationDate;
  final int? companyId;
  final int? modelId;
  final int? statusId;
  final int? locationId;
  final int? fuelTypeId;
  final int? categoryId;
  final bool isTruck;
  final bool isUsed;
  final DateTime? purchaseDate;
  final VehicleCategoryModel? category;
  final VehicleModelInfoModel? model;

  VehicleModel({
    required super.id,
    this.kilometers,
    super.plate,
    this.notes,
    this.vehicleNumber,
    this.registrationDate,
    this.companyId,
    this.modelId,
    this.statusId,
    this.locationId,
    this.fuelTypeId,
    this.categoryId,
    this.isTruck = false,
    this.isUsed = false,
    this.purchaseDate,
    this.category,
    this.model,
    String? description,
  }) : super(
          description: description ?? model?.description,
          vehicleNumber: vehicleNumber,
        );

  factory VehicleModel.fromJson(Map<String, dynamic> json) {
    return VehicleModel(
      id: json['id'] as int,
      kilometers: json['chilometri'] as String?,
      plate: json['targa'] as String?,
      notes: json['note'] as String?,
      vehicleNumber: json['NumeroVeicolo'] as int?,
      registrationDate: json['data_immatricolazione'] != null
          ? DateTime.tryParse(json['data_immatricolazione'])
          : null,
      companyId: json['fk_azienda'] as int?,
      modelId: json['fk_modello'] as int?,
      statusId: json['fk_stato'] as int?,
      locationId: json['fk_sede'] as int?,
      fuelTypeId: json['fk_tipo_carburante'] as int?,
      categoryId: json['fk_categoria'] as int?,
      isTruck: (json['Autocarro'] as int?) == 1,
      isUsed: (json['usato'] as int?) == 1,
      purchaseDate: json['data_acquisto'] != null
          ? DateTime.tryParse(json['data_acquisto'])
          : null,
      category: json['categoria'] != null
          ? VehicleCategoryModel.fromJson(json['categoria'])
          : null,
      model: json['modello'] != null
          ? VehicleModelInfoModel.fromJson(json['modello'])
          : null,
      description: json['descrizione'] as String?,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'chilometri': kilometers,
      'targa': plate,
      'note': notes,
      'NumeroVeicolo': vehicleNumber,
      'data_immatricolazione': registrationDate?.toIso8601String(),
      'fk_azienda': companyId,
      'fk_modello': modelId,
      'fk_stato': statusId,
      'fk_sede': locationId,
      'fk_tipo_carburante': fuelTypeId,
      'fk_categoria': categoryId,
      'Autocarro': isTruck ? 1 : 0,
      'usato': isUsed ? 1 : 0,
      'data_acquisto': purchaseDate?.toIso8601String(),
      'categoria': category?.toJson(),
      'modello': model?.toJson(),
    };
  }

  @override
  List<Object?> get props => [
        id,
        kilometers,
        plate,
        notes,
        vehicleNumber,
        registrationDate,
        companyId,
        modelId,
        statusId,
        locationId,
        fuelTypeId,
        categoryId,
        isTruck,
        isUsed,
        purchaseDate,
        category,
        model,
      ];
}

class VehicleCategoryModel extends Equatable {
  final int id;
  final String? category;
  final String? type;
  final int? costItemId;

  const VehicleCategoryModel({
    required this.id,
    this.category,
    this.type,
    this.costItemId,
  });

  factory VehicleCategoryModel.fromJson(Map<String, dynamic> json) {
    return VehicleCategoryModel(
      id: json['id'] as int,
      category: json['Categoria'] as String?,
      type: json['Tipo'] as String?,
      costItemId: json['fk_voce_costo'] as int?,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'Categoria': category,
      'Tipo': type,
      'fk_voce_costo': costItemId,
    };
  }

  @override
  List<Object?> get props => [id, category, type, costItemId];
}

class VehicleModelInfoModel extends Equatable {
  final int id;
  final int? brandId;
  final String? description;
  final Lookup? brand;

  const VehicleModelInfoModel({
    required this.id,
    this.brandId,
    this.description,
    this.brand,
  });

  factory VehicleModelInfoModel.fromJson(Map<String, dynamic> json) {
    return VehicleModelInfoModel(
      id: json['id'] as int,
      brandId: json['fk_marca'] as int?,
      description: json['descrizione'] as String?,
      brand: json['marca'] != null ? Lookup.fromJson(json['marca']) : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'fk_marca': brandId,
      'descrizione': description,
      'marca': brand?.toJson(),
    };
  }

  @override
  List<Object?> get props => [id, brandId, description, brand];
}

