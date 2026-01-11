import 'package:vaultflow_app/features/transactions/domain/entities/transaction_entity.dart';

class TransactionModel extends TransactionEntity {
  const TransactionModel({
    required String id,
    required DateTime date,
    DateTime? valueDate,
    required double amount,
    required String type,
    required String description,
    String? categoryId,
    String? fromAssetId,
    String? toAssetId,
    required bool isReconciled,
    required String importSource,
    String? importRef,
    String? notes,
  }) : super(
          id: id,
          date: date,
          valueDate: valueDate,
          amount: amount,
          type: type,
          description: description,
          categoryId: categoryId,
          fromAssetId: fromAssetId,
          toAssetId: toAssetId,
          isReconciled: isReconciled,
          importSource: importSource,
          importRef: importRef,
          notes: notes,
        );

  factory TransactionModel.fromJson(Map<String, dynamic> json) {
    return TransactionModel(
      id: json['id'],
      date: DateTime.parse(json['date']),
      valueDate: json['value_date'] != null
          ? DateTime.parse(json['value_date'])
          : null,
      amount: (json['amount'] as num).toDouble(),
      type: json['type'],
      description: json['description'],
      categoryId: json['category_id'],
      fromAssetId: json['from_asset_id'],
      toAssetId: json['to_asset_id'],
      isReconciled: json['is_reconciled'] ?? false,
      importSource: json['import_source'] ?? 'MANUAL',
      importRef: json['import_ref'],
      notes: json['notes'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'date': date.toIso8601String(),
      'value_date': valueDate?.toIso8601String(),
      'amount': amount,
      'type': type,
      'description': description,
      'category_id': categoryId,
      'from_asset_id': fromAssetId,
      'to_asset_id': toAssetId,
      'is_reconciled': isReconciled,
      'import_source': importSource,
      'import_ref': importRef,
      'notes': notes,
    };
  }
}
