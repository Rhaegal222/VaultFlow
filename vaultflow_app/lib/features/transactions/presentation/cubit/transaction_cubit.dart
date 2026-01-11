import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/transactions/domain/entities/transaction_entity.dart';
import 'package:vaultflow_app/features/transactions/domain/repositories/transaction_repository.dart';

part 'transaction_state.dart';

class TransactionCubit extends Cubit<TransactionState> {
  final TransactionRepository repository;

  TransactionCubit({required this.repository}) : super(TransactionInitial());

  Future<void> loadTransactions({int limit = 50, String? type}) async {
    emit(TransactionLoading());
    final result = await repository.getTransactions(limit: limit, type: type);

    result.fold(
      (failure) => emit(TransactionError(
          message: 'Failed to load transactions')), // Map Failure to message
      (transactions) => emit(TransactionLoaded(transactions: transactions)),
    );
  }
}
