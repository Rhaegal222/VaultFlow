import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/error/domain/usecases/open_location_settings.dart';
import 'package:vaultflow_app/features/error/domain/usecases/request_location_permissions.dart';
import 'package:vaultflow_app/features/error/domain/usecases/retry_system_checks.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/error_state.dart';

class LocationErrorCubit extends Cubit<ErrorState> {
  final RetrySystemChecks _retrySystemChecks;
  final OpenLocationSettings _openLocationSettings;
  final RequestLocationPermissions _requestLocationPermissions;

  LocationErrorCubit({
    required RetrySystemChecks retrySystemChecks,
    required OpenLocationSettings openLocationSettings,
    required RequestLocationPermissions requestLocationPermissions,
  })  : _retrySystemChecks = retrySystemChecks,
        _openLocationSettings = openLocationSettings,
        _requestLocationPermissions = requestLocationPermissions,
        super(ErrorInitial());

  Future<void> retry() async {
    emit(ErrorLoading());
    final result = await _retrySystemChecks();
    result.fold(
      (failure) => emit(ErrorActionFailure(failure.message)),
      (_) => emit(ErrorActionSuccess()),
    );
  }

  Future<void> openLocationSettings() async {
    await _openLocationSettings();
  }

  Future<void> requestPermissions() async {
    final result = await _requestLocationPermissions();
    result.fold(
      (failure) => emit(ErrorActionFailure(failure.message)),
      (_) => null,
    );
  }
}

