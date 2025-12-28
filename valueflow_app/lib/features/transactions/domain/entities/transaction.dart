import 'package:equatable/equatable.dart';

/// Transaction entity for financial operations history.
/// Following Protocol V3: NO 'Entity' suffix, immutable, extends Equatable.
class Transaction extends Equatable {
  final String id;
  final String type; // 'deposit', 'withdraw', 'transfer', 'set'
  final double amount;
  final String? assetId;
  final String? fundId;
  final String? vehicleId;
  final String? category;
  final String? note;
  final DateTime date;
  final DateTime createdAt;

  const Transaction({
    required this.id,
    required this.type,
    required this.amount,
    this.assetId,
    this.fundId,
    this.vehicleId,
    this.category,
    this.note,
    required this.date,
    required this.createdAt,
  });

  @override
  List<Object?> get props => [
        id,
        type,
        amount,
        assetId,
        fundId,
        vehicleId,
        category,
        note,
        date,
        createdAt
      ];
}
