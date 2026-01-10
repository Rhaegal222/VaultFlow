import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/error/domain/usecases/retry_system_checks.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/error_state.dart';

class ServerUnreachableErrorCubit extends Cubit<ErrorState> {
  final RetrySystemChecks _retrySystemChecks;

  ServerUnreachableErrorCubit({
    required RetrySystemChecks retrySystemChecks,
  })  : _retrySystemChecks = retrySystemChecks,
        super(ErrorInitial());

  Future<void> retry() async {
    emit(ErrorLoading());
    final result = await _retrySystemChecks();
    result.fold(
      (failure) {
        if (!isClosed) emit(ErrorActionFailure(failure.message));
      },
      (_) {
        if (!isClosed) emit(ErrorActionSuccess());
      },
    );
  }
}

