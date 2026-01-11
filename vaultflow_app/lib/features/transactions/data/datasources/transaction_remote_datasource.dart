import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/transactions/data/models/transaction_model.dart';

abstract class TransactionRemoteDataSource {
  Future<List<TransactionModel>> getTransactions(
      {int limit = 50, String? type});
  Future<TransactionModel> createTransaction(Map<String, dynamic> data);
  Future<TransactionModel> updateTransaction(
      String id, Map<String, dynamic> data);
  Future<void> deleteTransaction(String id);
}

class TransactionRemoteDataSourceImpl implements TransactionRemoteDataSource {
  final Dio client;

  TransactionRemoteDataSourceImpl({required this.client});

  @override
  Future<List<TransactionModel>> getTransactions(
      {int limit = 50, String? type}) async {
    final Map<String, dynamic> queryParams = {'limit': limit};
    if (type != null) {
      queryParams['type'] = type;
    }

    // Using raw string for now as specific endpoints constants file might not be fully updated
    final response =
        await client.get('/api/v1/transactions', queryParameters: queryParams);

    if (response.statusCode == 200) {
      final List<dynamic> data =
          response.data['data']['data']; // Pagination structure
      return data.map((json) => TransactionModel.fromJson(json)).toList();
    } else {
      throw ServerException('Failed to get transactions');
    }
  }

  @override
  Future<TransactionModel> createTransaction(Map<String, dynamic> data) async {
    final response = await client.post('/api/v1/transactions', data: data);

    if (response.statusCode == 201) {
      return TransactionModel.fromJson(response.data['data']);
    } else {
      throw ServerException('Failed to get transactions');
    }
  }

  @override
  Future<TransactionModel> updateTransaction(
      String id, Map<String, dynamic> data) async {
    final response = await client.put('/api/v1/transactions/$id', data: data);

    if (response.statusCode == 200) {
      return TransactionModel.fromJson(response.data['data']);
    } else {
      throw ServerException('Failed to update transaction');
    }
  }

  @override
  Future<void> deleteTransaction(String id) async {
    final response = await client.delete('/api/v1/transactions/$id');

    if (response.statusCode != 200) {
      throw ServerException('Failed to delete transaction');
    }
  }
}
