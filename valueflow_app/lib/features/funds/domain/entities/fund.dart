import 'package:equatable/equatable.dart';

/// Fund entity representing a sinking fund or savings goal.
/// Following Protocol V3: NO 'Entity' suffix, immutable, extends Equatable.
class Fund extends Equatable {
  final String id;
  final String name;
  final double targetAmount;
  final double currentAmount;
  final double monthlyAllocation;
  final String? icon;
  final DateTime? targetDate;
  final DateTime createdAt;
  final DateTime updatedAt;

  const Fund({
    required this.id,
    required this.name,
    required this.targetAmount,
    required this.currentAmount,
    required this.monthlyAllocation,
    this.icon,
    this.targetDate,
    required this.createdAt,
    required this.updatedAt,
  });

  double get progress =>
      targetAmount > 0 ? (currentAmount / targetAmount).clamp(0.0, 1.0) : 0.0;

  @override
  List<Object?> get props => [
        id,
        name,
        targetAmount,
        currentAmount,
        monthlyAllocation,
        icon,
        targetDate,
        createdAt,
        updatedAt
      ];
}
