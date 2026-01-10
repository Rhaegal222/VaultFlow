import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/error/domain/usecases/open_date_time_settings.dart';
import 'package:vaultflow_app/features/error/domain/usecases/retry_system_checks.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/error_state.dart';

class TimeErrorCubit extends Cubit<ErrorState> {
  final RetrySystemChecks _retrySystemChecks;
  final OpenDateTimeSettings _openDateTimeSettings;

  TimeErrorCubit({
    required RetrySystemChecks retrySystemChecks,
    required OpenDateTimeSettings openDateTimeSettings,
  })  : _retrySystemChecks = retrySystemChecks,
        _openDateTimeSettings = openDateTimeSettings,
        super(ErrorInitial());

  Future<void> retry() async {
    if (isClosed) return;
    emit(ErrorLoading());
    final result = await _retrySystemChecks();
    if (isClosed) return;
    result.fold(
      (failure) => emit(ErrorActionFailure(failure.message)),
      (_) => emit(ErrorActionSuccess()),
    );
  }

  Future<void> openSettings() async {
    await _openDateTimeSettings();
  }
}

