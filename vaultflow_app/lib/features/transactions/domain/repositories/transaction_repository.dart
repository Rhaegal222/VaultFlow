import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/transactions/domain/entities/transaction_entity.dart';

abstract class TransactionRepository {
  Future<Either<Failure, List<TransactionEntity>>> getTransactions({
    int limit = 50,
    String? type,
  });

  Future<Either<Failure, TransactionEntity>> createTransaction(
      Map<String, dynamic> data);

  Future<Either<Failure, TransactionEntity>> updateTransaction(
      String id, Map<String, dynamic> data);

  Future<Either<Failure, void>> deleteTransaction(String id);
}
