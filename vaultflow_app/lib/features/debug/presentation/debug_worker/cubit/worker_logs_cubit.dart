import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_filter.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_sort_order_enum.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_logs_state.dart';
import 'package:vaultflow_app/features/debug/presentation/common/log_cubit_base.dart';

export 'worker_logs_state.dart';

/// Cubit for managing worker logs with filtering
class WorkerLogsCubit extends LogCubitInterface<WorkerLogsState> {
  final WorkerLogService _workerLogService;

  WorkerLogsCubit({
    required WorkerLogService workerLogService,
    String? workerKey,
  })  : _workerLogService = workerLogService,
        super(WorkerLogsState(workerKey: workerKey));

  /// Load logs and apply current filters
  Future<void> loadLogs() async {
    emit(state.copyWith(status: WorkerLogsStatus.loading));
    try {
      final workerKey = state.workerKey;
      final rawLogs = workerKey != null
          ? await _workerLogService.readLogsForWorker(workerKey)
          : await _workerLogService.readLogs();

      emit(state.copyWith(
        status: WorkerLogsStatus.success,
        allLogs: rawLogs,
      ));

      _applyFilters();
    } catch (e) {
      emit(state.copyWith(
        status: WorkerLogsStatus.failure,
        errorMessage: 'Failed to load logs: $e',
      ));
    }
  }

  void _applyFilters() {
    List<LogEntry> filtered = List.from(state.allLogs);

    // 1. Filter by Level
    if (state.filterLevels.isNotEmpty) {
      filtered = filtered.where((log) {
        return state.filterLevels.any((filter) {
          switch (filter) {
            case LogFilter.error:
              return log.level.name == 'error' || log.level.name == 'fatal';
            case LogFilter.warn:
              return log.level.name == 'warning';
            case LogFilter.info:
              return log.level.name == 'info';
            case LogFilter.debug:
              return log.level.name == 'debug';
            default:
              return true;
          }
        });
      }).toList();
    }

    // 2. Filter by Date
    if (state.fromDate != null) {
      final from = DateTime(
          state.fromDate!.year, state.fromDate!.month, state.fromDate!.day);
      filtered = filtered.where((log) => log.timestamp.isAfter(from)).toList();
    }
    if (state.toDate != null) {
      final to =
          DateTime(state.toDate!.year, state.toDate!.month, state.toDate!.day)
              .add(const Duration(days: 1)); // End of day
      filtered = filtered.where((log) => log.timestamp.isBefore(to)).toList();
    }

    // 3. Search Query
    if (state.searchQuery.isNotEmpty) {
      final query = state.searchQuery.toLowerCase();
      filtered = filtered.where((log) {
        return log.message.toLowerCase().contains(query) ||
            (log.tag?.toLowerCase().contains(query) ?? false) ||
            (log.category?.toLowerCase().contains(query) ?? false) ||
            (log.data.toString().toLowerCase().contains(query)); // data search
      }).toList();
    }

    // 4. Sort
    filtered.sort((a, b) {
      return state.sortOrder == LogSortOrder.dateDesc
          ? b.timestamp.compareTo(a.timestamp)
          : a.timestamp.compareTo(b.timestamp);
    });

    // 5. Limit
    if (filtered.length > state.logsLimit) {
      filtered = filtered.sublist(0, state.logsLimit);
    }

    emit(state.copyWith(
      logs: filtered,
      logsCount: filtered.length,
    ));
  }

  void setSearchQuery(String query) {
    emit(state.copyWith(searchQuery: query));
    _applyFilters();
  }

  void setFilterLevels(Set<LogFilter> levels) {
    emit(state.copyWith(filterLevels: levels));
    _applyFilters();
  }

  void setSortOrder(LogSortOrder order) {
    emit(state.copyWith(sortOrder: order));
    _applyFilters();
  }

  void setFromDate(DateTime? date) {
    emit(state.copyWith(fromDate: () => date));
    _applyFilters();
  }

  void setToDate(DateTime? date) {
    emit(state.copyWith(toDate: () => date));
    _applyFilters();
  }

  void setLogLimit(int limit) {
    emit(state.copyWith(logsLimit: limit));
    _applyFilters();
  }

  void clearFilters() {
    emit(state.copyWith(
      searchQuery: '',
      filterLevels: const {},
      sortOrder: LogSortOrder.dateDesc,
      fromDate: () => null,
      toDate: () => null,
      logsLimit: 100,
    ));
    _applyFilters();
  }

  /// Clear logs for active scope
  Future<void> clearLogs() async {
    try {
      if (state.workerKey != null) {
        await _workerLogService.clearLogsForWorker(state.workerKey!);
      } else {
        await _workerLogService.clearLogs();
      }
      await loadLogs(); // Reload after clearing
    } catch (e) {
      emit(state.copyWith(
        errorMessage: 'Failed to clear logs: $e',
      ));
    }
  }
}

