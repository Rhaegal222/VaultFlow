import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/error/domain/usecases/open_network_settings.dart';
import 'package:vaultflow_app/features/error/domain/usecases/retry_system_checks.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/error_state.dart';

class ConnectionErrorCubit extends Cubit<ErrorState> {
  final RetrySystemChecks _retrySystemChecks;
  final OpenNetworkSettings _openNetworkSettings;

  ConnectionErrorCubit({
    required RetrySystemChecks retrySystemChecks,
    required OpenNetworkSettings openNetworkSettings,
  })  : _retrySystemChecks = retrySystemChecks,
        _openNetworkSettings = openNetworkSettings,
        super(ErrorInitial());

  Future<void> retry() async {
    emit(ErrorLoading());
    final result = await _retrySystemChecks();
    result.fold(
      (failure) => emit(ErrorActionFailure(failure.message)),
      (_) => emit(ErrorActionSuccess()),
    );
  }

  Future<void> openSettings() async {
    await _openNetworkSettings();
  }
}

