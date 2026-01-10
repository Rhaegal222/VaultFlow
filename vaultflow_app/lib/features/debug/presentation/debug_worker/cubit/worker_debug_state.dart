import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/debug/domain/entities/worker_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/entities/foreground_service_debug_info.dart';

abstract class WorkerDebugState extends Equatable {
  const WorkerDebugState();

  @override
  List<Object?> get props => [];
}

class WorkerDebugInitial extends WorkerDebugState {}

class WorkerDebugLoading extends WorkerDebugState {}

class WorkerDebugLoaded extends WorkerDebugState {
  final List<WorkerDebugInfo> workers;
  final Map<String, bool> executingStates;
  final String searchTerm;
  final ForegroundServiceDebugInfo? foregroundServiceInfo;

  const WorkerDebugLoaded(
    this.workers, {
    this.executingStates = const {},
    this.searchTerm = '',
    this.foregroundServiceInfo,
  });

  List<WorkerDebugInfo> get _filteredWorkers {
    if (searchTerm.isEmpty) return workers;
    final lowerSearch = searchTerm.toLowerCase();
    return workers.where((w) {
      return w.name.toLowerCase().contains(lowerSearch) ||
          w.workerKey.toLowerCase().contains(lowerSearch) ||
          w.description.toLowerCase().contains(lowerSearch);
    }).toList();
  }

  List<WorkerDebugInfo> get scheduledWorkers =>
      _filteredWorkers.where((w) => w.isScheduled).toList();

  List<WorkerDebugInfo> get unscheduledWorkers =>
      _filteredWorkers.where((w) => !w.isScheduled).toList();

  int get totalExecutions =>
      workers.fold<int>(0, (sum, w) => sum + w.executionCount);

  String? get lastExecution {
    DateTime? latest;
    for (final worker in workers) {
      if (worker.lastExecution == null) continue;
      final execDate = DateTime.tryParse(worker.lastExecution!);
      if (execDate != null && (latest == null || execDate.isAfter(latest))) {
        latest = execDate;
      }
    }
    return latest?.toString();
  }

  bool isWorkerExecuting(String workerKey) =>
      executingStates[workerKey] ?? false;

  WorkerDebugLoaded copyWith({
    List<WorkerDebugInfo>? workers,
    Map<String, bool>? executingStates,
    String? searchTerm,
    ForegroundServiceDebugInfo? foregroundServiceInfo,
  }) {
    return WorkerDebugLoaded(
      workers ?? this.workers,
      executingStates: executingStates ?? this.executingStates,
      searchTerm: searchTerm ?? this.searchTerm,
      foregroundServiceInfo:
          foregroundServiceInfo ?? this.foregroundServiceInfo,
    );
  }

  @override
  List<Object?> get props =>
      [workers, executingStates, searchTerm, foregroundServiceInfo];
}

class WorkerDebugError extends WorkerDebugState {
  final String message;

  const WorkerDebugError(this.message);

  @override
  List<Object?> get props => [message];
}

