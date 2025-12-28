import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/features/funds/domain/entities/fund.dart';

/// Repository interface for Fund operations.
/// Following Protocol V3: abstract class, no 'I' prefix, Either return type.
abstract class FundRepository {
  Future<Either<Failure, List<Fund>>> getFunds();
  Future<Either<Failure, Fund>> getFundById(String id);
  Future<Either<Failure, Fund>> createFund(Fund fund);
  Future<Either<Failure, Fund>> updateFund(Fund fund);
  Future<Either<Failure, void>> deleteFund(String id);
  Future<Either<Failure, Fund>> allocateToFund(String id, double amount);
}
