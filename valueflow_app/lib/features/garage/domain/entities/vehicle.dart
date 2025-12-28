import 'package:equatable/equatable.dart';

/// Vehicle entity for garage management.
/// Following Protocol V3: NO 'Entity' suffix, immutable, extends Equatable.
class Vehicle extends Equatable {
  final String id;
  final String name;
  final String? plate;
  final String? brand;
  final String? model;
  final int? year;
  final double? purchasePrice;
  final DateTime? insuranceExpiry;
  final DateTime? taxExpiry;
  final DateTime? inspectionExpiry;
  final double emergencyFund;
  final DateTime createdAt;
  final DateTime updatedAt;

  const Vehicle({
    required this.id,
    required this.name,
    this.plate,
    this.brand,
    this.model,
    this.year,
    this.purchasePrice,
    this.insuranceExpiry,
    this.taxExpiry,
    this.inspectionExpiry,
    required this.emergencyFund,
    required this.createdAt,
    required this.updatedAt,
  });

  @override
  List<Object?> get props => [
        id,
        name,
        plate,
        brand,
        model,
        year,
        purchasePrice,
        insuranceExpiry,
        taxExpiry,
        inspectionExpiry,
        emergencyFund,
        createdAt,
        updatedAt
      ];
}
