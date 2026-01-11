import 'package:vaultflow_app/features/assets/domain/entities/asset_entity.dart';

class AssetModel extends AssetEntity {
  const AssetModel({
    required super.id,
    required super.name,
    required super.type,
    required super.trackingEnabled,
    required super.balance,
    super.interestConfig,
  });

  factory AssetModel.fromJson(Map<String, dynamic> json) {
    return AssetModel(
      id: json['id'],
      name: json['name'],
      type: AssetType.values.firstWhere(
        (e) => e.name == json['type'],
        orElse: () => AssetType.LIQUIDITY,
      ),
      trackingEnabled: json['tracking_enabled'] ?? true,
      balance: (json['balance'] as num).toDouble(),
      interestConfig: json['interest_config'],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'type': type.name,
      'tracking_enabled': trackingEnabled,
      'balance': balance,
      'interest_config': interestConfig,
    };
  }
}
