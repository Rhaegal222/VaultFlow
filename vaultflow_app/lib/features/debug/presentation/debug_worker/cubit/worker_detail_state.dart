import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/features/debug/domain/entities/worker_debug_info.dart';

/// Base state for worker detail page
abstract class WorkerDetailState extends Equatable {
  @override
  List<Object?> get props => [];
}

/// Initial state
class WorkerDetailInitial extends WorkerDetailState {}

/// Loading state
class WorkerDetailLoading extends WorkerDetailState {}

/// Loaded state with worker info and logs
class WorkerDetailLoaded extends WorkerDetailState {
  final WorkerDebugInfo worker;
  final List<LogEntry> logs;

  WorkerDetailLoaded({
    required this.worker,
    required this.logs,
  });

  @override
  List<Object?> get props => [worker, logs];

  WorkerDetailLoaded copyWith({
    WorkerDebugInfo? worker,
    List<LogEntry>? logs,
  }) {
    return WorkerDetailLoaded(
      worker: worker ?? this.worker,
      logs: logs ?? this.logs,
    );
  }
}

/// Error state
class WorkerDetailError extends WorkerDetailState {
  final String message;

  WorkerDetailError(this.message);

  @override
  List<Object?> get props => [message];
}

