// lib/features/system_health/domain/entities/system_check_result.dart

import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';

/// Result of a single system check
class SystemCheckResult extends Equatable {
  final CheckId checkId;
  final bool success;
  final String? message;
  final bool skipped;
  final DateTime timestamp;

  const SystemCheckResult({
    required this.checkId,
    required this.success,
    this.message,
    this.skipped = false,
    required this.timestamp,
  });

  /// Factory for successful check
  factory SystemCheckResult.success(CheckId id, {String? message}) =>
      SystemCheckResult(
        checkId: id,
        success: true,
        message: message,
        timestamp: DateTime.now(),
      );

  /// Factory for failed check
  factory SystemCheckResult.failure(CheckId id, String message) =>
      SystemCheckResult(
        checkId: id,
        success: false,
        message: message,
        timestamp: DateTime.now(),
      );

  /// Factory for skipped check
  factory SystemCheckResult.skipped(CheckId id, String reason) =>
      SystemCheckResult(
        checkId: id,
        success: true,
        skipped: true,
        message: reason,
        timestamp: DateTime.now(),
      );

  bool get isOk => success && !skipped;
  bool get isFailure => !success && !skipped;

  @override
  List<Object?> get props => [checkId, success, message, skipped, timestamp];
}

