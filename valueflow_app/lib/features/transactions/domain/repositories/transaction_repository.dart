import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/features/transactions/domain/entities/transaction.dart';

/// Repository interface for Transaction operations.
/// Following Protocol V3: abstract class, no 'I' prefix, Either return type.
abstract class TransactionRepository {
  Future<Either<Failure, List<Transaction>>> getTransactions();
  Future<Either<Failure, List<Transaction>>> getTransactionsByAsset(
      String assetId);
  Future<Either<Failure, List<Transaction>>> getTransactionsByFund(
      String fundId);
  Future<Either<Failure, List<Transaction>>> getTransactionsByVehicle(
      String vehicleId);
  Future<Either<Failure, Transaction>> createTransaction(
      Transaction transaction);
}
