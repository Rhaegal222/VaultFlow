import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_workers_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_worker_logs.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_detail_state.dart';

/// Cubit for managing worker detail page state
class WorkerDetailCubit extends Cubit<WorkerDetailState> {
  final GetWorkersDebugInfo _getWorkersDebugInfo;
  final GetWorkerLogs _getWorkerLogs;

  WorkerDetailCubit({
    required GetWorkersDebugInfo getWorkersDebugInfo,
    required GetWorkerLogs getWorkerLogs,
  })  : _getWorkersDebugInfo = getWorkersDebugInfo,
        _getWorkerLogs = getWorkerLogs,
        super(WorkerDetailInitial());

  /// Load worker detail and logs
  Future<void> loadWorkerDetail(String workerKey) async {
    emit(WorkerDetailLoading());

    try {
      // Get all workers info
      final workersResult = await _getWorkersDebugInfo();

      await workersResult.fold(
        (failure) {
          emit(WorkerDetailError(failure.message));
        },
        (workers) async {
          // Find the specific worker
          final worker = workers.firstWhere(
            (w) => w.workerKey == workerKey,
            orElse: () => throw Exception('Worker not found'),
          );

          // Get worker logs
          final logsResult = await _getWorkerLogs(workerKey);

          logsResult.fold(
            (failure) {
              emit(WorkerDetailError(failure.message));
            },
            (logs) {
              emit(WorkerDetailLoaded(
                worker: worker,
                logs: logs,
              ));
            },
          );
        },
      );
    } catch (e) {
      emit(WorkerDetailError(e.toString()));
    }
  }

  /// Refresh worker detail
  Future<void> refresh() async {
    final currentState = state;
    if (currentState is WorkerDetailLoaded) {
      await loadWorkerDetail(currentState.worker.workerKey);
    }
  }
}

