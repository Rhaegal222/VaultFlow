import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/transactions/data/datasources/transaction_remote_datasource.dart';
import 'package:vaultflow_app/features/transactions/domain/entities/transaction_entity.dart';
import 'package:vaultflow_app/features/transactions/domain/repositories/transaction_repository.dart';

class TransactionRepositoryImpl implements TransactionRepository {
  final TransactionRemoteDataSource remoteDataSource;

  TransactionRepositoryImpl({required this.remoteDataSource});

  @override
  Future<Either<Failure, List<TransactionEntity>>> getTransactions(
      {int limit = 50, String? type}) async {
    try {
      final remoteTransactions =
          await remoteDataSource.getTransactions(limit: limit, type: type);
      return Right(remoteTransactions);
    } on ServerException {
      return Left(ServerFailure('Server Error'));
    }
  }

  @override
  Future<Either<Failure, TransactionEntity>> createTransaction(
      Map<String, dynamic> data) async {
    try {
      final transaction = await remoteDataSource.createTransaction(data);
      return Right(transaction);
    } on ServerException {
      return Left(ServerFailure('Server Error'));
    }
  }

  @override
  Future<Either<Failure, TransactionEntity>> updateTransaction(
      String id, Map<String, dynamic> data) async {
    try {
      final transaction = await remoteDataSource.updateTransaction(id, data);
      return Right(transaction);
    } on ServerException {
      return Left(ServerFailure('Server Error'));
    }
  }

  @override
  Future<Either<Failure, void>> deleteTransaction(String id) async {
    try {
      await remoteDataSource.deleteTransaction(id);
      return const Right(null);
    } on ServerException {
      return Left(ServerFailure('Server Error'));
    }
  }
}
