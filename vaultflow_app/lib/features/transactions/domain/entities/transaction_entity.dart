import 'package:equatable/equatable.dart';

class TransactionEntity extends Equatable {
  final String id;
  final DateTime date;
  final DateTime? valueDate;
  final double amount;
  final String type; // INCOME, EXPENSE, TRANSFER, SET
  final String description;
  final String? categoryId;
  final String? fromAssetId;
  final String? toAssetId;
  final bool isReconciled;
  final String importSource; // MANUAL, CSV, OFX
  final String? importRef;
  final String? notes;

  const TransactionEntity({
    required this.id,
    required this.date,
    this.valueDate,
    required this.amount,
    required this.type,
    required this.description,
    this.categoryId,
    this.fromAssetId,
    this.toAssetId,
    required this.isReconciled,
    required this.importSource,
    this.importRef,
    this.notes,
  });

  @override
  List<Object?> get props => [
        id,
        date,
        valueDate,
        amount,
        type,
        description,
        categoryId,
        fromAssetId,
        toAssetId,
        isReconciled,
        importSource,
        importRef,
        notes,
      ];
}
