import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_filter.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_sort_order_enum.dart';

/// Entity representing debug log information with filters and metadata
class LogDebugInfo extends Equatable {
  final List<LogEntry> logs;
  final int totalCount;
  final LogFilter filterLevel;
  final LogSortOrder sortOrder;
  final DateTime? fromDate;
  final DateTime? toDate;
  final int logLimit;
  final String searchQuery;

  const LogDebugInfo({
    required this.logs,
    required this.totalCount,
    this.filterLevel = LogFilter.all,
    this.sortOrder = LogSortOrder.dateDesc,
    this.fromDate,
    this.toDate,
    this.logLimit = 100,
    this.searchQuery = '',
  });

  bool get hasActiveFilters =>
      filterLevel != LogFilter.all ||
      searchQuery.isNotEmpty ||
      fromDate != null ||
      toDate != null ||
      logLimit != 100;

  LogDebugInfo copyWith({
    List<LogEntry>? logs,
    int? totalCount,
    LogFilter? filterLevel,
    LogSortOrder? sortOrder,
    DateTime? fromDate,
    DateTime? toDate,
    int? logLimit,
    String? searchQuery,
  }) {
    return LogDebugInfo(
      logs: logs ?? this.logs,
      totalCount: totalCount ?? this.totalCount,
      filterLevel: filterLevel ?? this.filterLevel,
      sortOrder: sortOrder ?? this.sortOrder,
      fromDate: fromDate ?? this.fromDate,
      toDate: toDate ?? this.toDate,
      logLimit: logLimit ?? this.logLimit,
      searchQuery: searchQuery ?? this.searchQuery,
    );
  }

  @override
  List<Object?> get props => [
        logs,
        totalCount,
        filterLevel,
        sortOrder,
        fromDate,
        toDate,
        logLimit,
        searchQuery,
      ];
}

