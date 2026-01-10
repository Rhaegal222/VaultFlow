// lib/features/debug/presentation/debug_worker/cubit/worker_debug_cubit.dart

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/force_run_worker.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_workers_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/refresh_workers_debug_info.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_debug_state.dart';
import 'package:vaultflow_app/features/debug/data/datasources/foreground_service_debug_datasource.dart';

import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/cancel_worker.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/cancel_all_workers.dart';

class WorkerDebugCubit extends Cubit<WorkerDebugState> {
  final GetWorkersDebugInfo getWorkersDebugInfo;
  final ForceRunWorker forceRunWorker;
  final RefreshWorkersDebugInfo refreshWorkersDebugInfo;
  final CancelWorker cancelWorkerUseCase;
  final CancelAllWorkers cancelAllWorkersUseCase;
  final ForegroundServiceDebugDataSource? foregroundServiceDebugDataSource;

  WorkerDebugCubit({
    required this.getWorkersDebugInfo,
    required this.forceRunWorker,
    required this.refreshWorkersDebugInfo,
    required this.cancelWorkerUseCase,
    required this.cancelAllWorkersUseCase,
    this.foregroundServiceDebugDataSource,
  }) : super(WorkerDebugInitial());

  Future<void> loadWorkers() async {
    emit(WorkerDebugLoading());

    final result = await getWorkersDebugInfo();
    final foregroundInfo =
        await foregroundServiceDebugDataSource?.getDebugInfo();

    result.fold(
      (failure) => emit(WorkerDebugError(failure.message)),
      (workers) => emit(WorkerDebugLoaded(
        workers,
        foregroundServiceInfo: foregroundInfo,
      )),
    );
  }

  Future<void> refresh() async {
    await refreshWorkersDebugInfo();
    await loadWorkers();
  }

  Future<void> forceRun(String workerKey) async {
    final currentState = state;
    if (currentState is! WorkerDebugLoaded) return;

    // Mark as executing
    final executingStates =
        Map<String, bool>.from(currentState.executingStates);
    executingStates[workerKey] = true;
    emit(currentState.copyWith(executingStates: executingStates));

    // Execute
    await forceRunWorker(workerKey);

    // Wait a bit and refresh
    await Future.delayed(const Duration(seconds: 1));
    await loadWorkers();
  }

  Future<void> cancelWorker(String workerKey) async {
    await cancelWorkerUseCase(workerKey);
    await loadWorkers();
  }

  Future<void> cancelAllWorkers() async {
    await cancelAllWorkersUseCase(NoParams());
    await loadWorkers();
  }

  void filterWorkers(String searchTerm) {
    final currentState = state;
    if (currentState is! WorkerDebugLoaded) return;

    emit(currentState.copyWith(searchTerm: searchTerm));
  }

  // --- Foreground Service Controls ---

  Future<void> startForegroundService() async {
    await foregroundServiceDebugDataSource?.startService();
    await loadWorkers();
  }

  Future<void> stopForegroundService() async {
    await foregroundServiceDebugDataSource?.stopService();
    await loadWorkers();
  }

  Future<void> forceGpsTracking() async {
    // Force run the location_tracking task
    await forceRun('location_tracking');
  }
}

