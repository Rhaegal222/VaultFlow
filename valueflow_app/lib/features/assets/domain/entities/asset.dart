import 'package:equatable/equatable.dart';

/// Asset entity representing a financial account or investment.
/// Following Protocol V3: NO 'Entity' suffix, immutable, extends Equatable.
class Asset extends Equatable {
  final String id;
  final String name;
  final String type; // 'cash', 'investment', 'crypto', 'property'
  final double balance;
  final String? institution;
  final String? icon;
  final DateTime createdAt;
  final DateTime updatedAt;

  const Asset({
    required this.id,
    required this.name,
    required this.type,
    required this.balance,
    this.institution,
    this.icon,
    required this.createdAt,
    required this.updatedAt,
  });

  @override
  List<Object?> get props =>
      [id, name, type, balance, institution, icon, createdAt, updatedAt];
}
