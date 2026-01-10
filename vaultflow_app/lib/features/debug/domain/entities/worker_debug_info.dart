// lib/features/debug/domain/entities/worker_debug_info.dart

import 'package:equatable/equatable.dart';

/// Entity representing debug information for a background worker
class WorkerDebugInfo extends Equatable {
  final String name;
  final String workerKey;
  final String description;
  final Duration interval;
  final String category;
  final bool isScheduled;
  final int executionCount;
  final String? lastExecution;
  final String? lastStatus;
  final bool isExecuting;

  const WorkerDebugInfo({
    required this.name,
    required this.workerKey,
    required this.description,
    required this.interval,
    required this.category,
    this.isScheduled = false,
    this.executionCount = 0,
    this.lastExecution,
    this.lastStatus,
    this.isExecuting = false,
  });

  String get statusText {
    if (isScheduled) return 'SCHEDULED';
    if (lastExecution != null) {
      if (lastStatus == 'OK') return 'COMPLETED';
      if (lastStatus == 'FAIL') return 'FAILED';
      return 'COMPLETED';
    }
    return 'NOT SCHEDULED';
  }

  DateTime? get nextExecution {
    if (!isScheduled || lastExecution == null) return null;
    final last = DateTime.tryParse(lastExecution!);
    if (last == null) return null;
    return last.add(interval);
  }

  WorkerDebugInfo copyWith({
    String? name,
    String? workerKey,
    String? description,
    Duration? interval,
    String? category,
    bool? isScheduled,
    int? executionCount,
    String? lastExecution,
    String? lastStatus,
    bool? isExecuting,
  }) {
    return WorkerDebugInfo(
      name: name ?? this.name,
      workerKey: workerKey ?? this.workerKey,
      description: description ?? this.description,
      interval: interval ?? this.interval,
      category: category ?? this.category,
      isScheduled: isScheduled ?? this.isScheduled,
      executionCount: executionCount ?? this.executionCount,
      lastExecution: lastExecution ?? this.lastExecution,
      lastStatus: lastStatus ?? this.lastStatus,
      isExecuting: isExecuting ?? this.isExecuting,
    );
  }

  @override
  List<Object?> get props => [
        name,
        workerKey,
        description,
        interval,
        category,
        isScheduled,
        executionCount,
        lastExecution,
        lastStatus,
        isExecuting,
      ];
}
