import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_filter.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_sort_order_enum.dart';
import 'package:vaultflow_app/features/debug/presentation/common/log_cubit_base.dart';

enum LogDebugStatus { initial, loading, success, failure }

class LogDebugState extends Equatable implements LogStateInterface {
  final LogDebugStatus status;
  final List<LogEntry> logs;
  final int logsCount;
  final Set<LogFilter> filterLevels;
  final LogSortOrder sortOrder;
  final DateTime? fromDate;
  final DateTime? toDate;
  final int logsLimit;
  final String searchQuery;
  final String? errorMessage;

  const LogDebugState({
    this.status = LogDebugStatus.initial,
    this.logs = const [],
    this.logsCount = 0,
    this.filterLevels = const {},
    this.sortOrder = LogSortOrder.dateDesc,
    this.fromDate,
    this.toDate,
    this.logsLimit = 100,
    this.searchQuery = '',
    this.errorMessage,
  });

  @override
  bool get isSuccess => status == LogDebugStatus.success;

  bool get hasActiveFilters =>
      filterLevels.isNotEmpty ||
      searchQuery.isNotEmpty ||
      fromDate != null ||
      toDate != null ||
      logsLimit != 100;

  LogDebugState copyWith({
    LogDebugStatus? status,
    List<LogEntry>? logs,
    int? logsCount,
    Set<LogFilter>? filterLevels,
    LogSortOrder? sortOrder,
    DateTime? Function()? fromDate,
    DateTime? Function()? toDate,
    int? logsLimit,
    String? searchQuery,
    String? errorMessage,
  }) {
    return LogDebugState(
      status: status ?? this.status,
      logs: logs ?? this.logs,
      logsCount: logsCount ?? this.logsCount,
      filterLevels: filterLevels ?? this.filterLevels,
      sortOrder: sortOrder ?? this.sortOrder,
      fromDate: fromDate != null ? fromDate() : this.fromDate,
      toDate: toDate != null ? toDate() : this.toDate,
      logsLimit: logsLimit ?? this.logsLimit,
      searchQuery: searchQuery ?? this.searchQuery,
      errorMessage:
          errorMessage, // Error message is transient, so it resets unless explicitly passed
    );
  }

  @override
  List<Object?> get props => [
        status,
        logs,
        logsCount,
        filterLevels,
        sortOrder,
        fromDate,
        toDate,
        logsLimit,
        searchQuery,
        errorMessage,
      ];
}

