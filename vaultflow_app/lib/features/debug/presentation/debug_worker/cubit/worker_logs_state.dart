import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_filter.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_sort_order_enum.dart';

import 'package:vaultflow_app/features/debug/presentation/common/log_cubit_base.dart';

enum WorkerLogsStatus { initial, loading, success, failure }

class WorkerLogsState extends Equatable implements LogStateInterface {
  final WorkerLogsStatus status;

  final List<LogEntry> logs;
  final List<LogEntry> allLogs; // Keep all logs to support local filtering
  final int logsCount;
  final String? workerKey;
  final Set<LogFilter> filterLevels;
  final LogSortOrder sortOrder;
  final DateTime? fromDate;
  final DateTime? toDate;
  final int logsLimit;
  final String searchQuery;
  final String? errorMessage;

  const WorkerLogsState({
    this.status = WorkerLogsStatus.initial,
    this.logs = const [],
    this.allLogs = const [],
    this.logsCount = 0,
    this.workerKey,
    this.filterLevels = const {},
    this.sortOrder = LogSortOrder.dateDesc,
    this.fromDate,
    this.toDate,
    this.logsLimit = 100,
    this.searchQuery = '',
    this.errorMessage,
  });

  @override
  bool get isSuccess => status == WorkerLogsStatus.success;

  @override
  bool get hasActiveFilters =>
      filterLevels.isNotEmpty ||
      searchQuery.isNotEmpty ||
      fromDate != null ||
      toDate != null ||
      logsLimit != 100;

  WorkerLogsState copyWith({
    WorkerLogsStatus? status,
    List<LogEntry>? logs,
    List<LogEntry>? allLogs,
    int? logsCount,
    Set<LogFilter>? filterLevels,
    LogSortOrder? sortOrder,
    DateTime? Function()? fromDate,
    DateTime? Function()? toDate,
    int? logsLimit,
    String? searchQuery,
    String? errorMessage,
  }) {
    return WorkerLogsState(
      workerKey: workerKey, // Preserve immutable workerKey
      status: status ?? this.status,
      logs: logs ?? this.logs,
      allLogs: allLogs ?? this.allLogs,
      logsCount: logsCount ?? this.logsCount,
      filterLevels: filterLevels ?? this.filterLevels,
      sortOrder: sortOrder ?? this.sortOrder,
      fromDate: fromDate != null ? fromDate() : this.fromDate,
      toDate: toDate != null ? toDate() : this.toDate,
      logsLimit: logsLimit ?? this.logsLimit,
      searchQuery: searchQuery ?? this.searchQuery,
      errorMessage: errorMessage,
    );
  }

  @override
  List<Object?> get props => [
        status,
        logs,
        allLogs,
        logsCount,
        workerKey,
        filterLevels,
        sortOrder,
        fromDate,
        toDate,
        logsLimit,
        searchQuery,
        errorMessage,
      ];
}

