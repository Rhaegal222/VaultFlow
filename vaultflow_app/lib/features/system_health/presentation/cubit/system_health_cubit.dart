// lib/features/system_health/presentation/cubit/system_health_cubit.dart

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/network/connectivity/connectivity_adapter.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';
import 'package:vaultflow_app/features/system_health/domain/usecases/check_system_health_usecase.dart';
import 'package:vaultflow_app/features/system_health/domain/usecases/run_single_check_usecase.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_state.dart';

import 'package:shared_preferences/shared_preferences.dart';

class SystemHealthCubit extends Cubit<SystemHealthState> {
  static const String kManualOfflineKey = 'system_health_manual_offline';

  final CheckSystemHealthUseCase checkSystemHealthUseCase;
  final RunSingleCheckUseCase runSingleCheckUseCase;
  final SharedPreferences sharedPreferences;

  bool _manualOfflineMode = false;
  bool get isManualOffline => _manualOfflineMode;

  SystemHealthCubit({
    required this.checkSystemHealthUseCase,
    required this.runSingleCheckUseCase,
    required this.sharedPreferences,
  }) : super(const SystemHealthHealthy()) {
    _manualOfflineMode = sharedPreferences.getBool(kManualOfflineKey) ?? false;
  }

  /// Enable or disable manual offline mode.
  /// When enabled, health checks are skipped to prevent network calls.
  /// Returns false if trying to enable but network is disabled (user must have
  /// connectivity to enter offline mode - this prevents abuse).
  Future<bool> setManualOffline(bool enabled) async {
    if (enabled) {
      // Check if network connectivity exists before allowing offline mode
      final connectivity = GetIt.I<ConnectivityAdapter>();
      final hasNetwork = await connectivity.hasConnectivity();
      if (!hasNetwork) {
        // User has disabled WiFi/Data - cannot enter offline mode
        // Emit issue so observers redirect to connection error page
        emit(const SystemHealthIssue('no_connection'));
        return false;
      }
    }

    _manualOfflineMode = enabled;
    await sharedPreferences.setBool(kManualOfflineKey, enabled);
    return true;
  }

  /// Run all system health checks
  Future<void> checkHealth() async {
    emit(const SystemHealthChecking());

    final result = await checkSystemHealthUseCase(
      ignoreNetworkCalls: _manualOfflineMode,
    );

    result.fold(
      (failure) => emit(SystemHealthError(failure.message)),
      (status) {
        if (status.isHealthy) {
          emit(const SystemHealthHealthy());
        } else {
          // Emit failure state with the first critical issue
          final criticalIssue = status.criticalIssueCode;
          if (criticalIssue != null) {
            emit(SystemHealthIssue(criticalIssue));
          } else {
            emit(const SystemHealthHealthy());
          }
        }
      },
    );
  }

  /// Run a single specific check
  Future<void> runSingleCheck(CheckId checkId) async {
    final result = await runSingleCheckUseCase(checkId);

    result.fold(
      (failure) => emit(SystemHealthError(failure.message)),
      (checkResult) {
        if (checkResult.isFailure) {
          // Map check ID to error code
          final errorCode = _mapCheckIdToErrorCode(checkId);
          emit(SystemHealthIssue(errorCode));
        }
      },
    );
  }

  /// Report an issue manually (for backward compatibility)
  void reportIssue(String code) {
    if (state is SystemHealthIssue &&
        (state as SystemHealthIssue).code == code) {
      return;
    }
    emit(SystemHealthIssue(code));
  }

  /// Clear any issues
  void clearIssue() {
    if (state is SystemHealthHealthy) return;
    emit(const SystemHealthHealthy());
  }

  /// Report HTTP timeout (backward compatibility)
  void reportHttpTimeout() {
    reportIssue('server_unreachable');
  }

  /// Get current issue code for routing
  String? get currentIssue {
    if (state is SystemHealthIssue) {
      return (state as SystemHealthIssue).code;
    }
    if (state is SystemHealthError) {
      return 'generic_error';
    }
    return null;
  }

  String _mapCheckIdToErrorCode(CheckId checkId) {
    switch (checkId) {
      case CheckId.connectivity:
        return 'no_connection';
      case CheckId.serverReachability:
        return 'server_unreachable';
      case CheckId.timeSync:
        return 'time_sync_error';
      case CheckId.location:
        return 'location_services_off';
      case CheckId.locationPermission:
        return 'location_permission_denied';
    }
  }
}

