import 'package:equatable/equatable.dart';

enum AssetType {
  LIQUIDITY,
  INVESTMENT,
  PHYSICAL,
  CRYPTO,
  PIGGY_BANK,
  ALLOCATION,
}

class AssetEntity extends Equatable {
  final String id;
  final String name;
  final AssetType type;
  final bool trackingEnabled;
  final double balance;
  final Map<String, dynamic>? interestConfig;

  const AssetEntity({
    required this.id,
    required this.name,
    required this.type,
    required this.trackingEnabled,
    required this.balance,
    this.interestConfig,
  });

  @override
  List<Object?> get props => [
        id,
        name,
        type,
        trackingEnabled,
        balance,
        interestConfig,
      ];
}
