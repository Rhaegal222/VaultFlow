import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';

/// - All required justifications from previous timestamp have been provided
class ValidateTimestampStart {
  final TimestampRepository repository;

  ValidateTimestampStart(this.repository);

  Future<Either<Failure, ValidationResult>> call() async {
    return await repository.validateTimestampStart();
  }
}

/// Result of timestamp start validation.
class ValidationResult {
  /// Whether starting a new timestamp is allowed
  final bool canStart;

  /// Reason why starting is not allowed (null if canStart is true)
  final String? reason;

  const ValidationResult({
    required this.canStart,
    this.reason,
  });

  factory ValidationResult.allowed() {
    return const ValidationResult(canStart: true);
  }

  factory ValidationResult.denied(
    String reason,
  ) {
    return ValidationResult(
      canStart: false,
      reason: reason,
    );
  }
}

