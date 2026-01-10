import 'dart:async';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_filter.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_sort_order_enum.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_logs_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/clear_all_logs.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_logs/cubit/log_debug_state.dart';
import 'package:vaultflow_app/features/debug/presentation/common/log_cubit_base.dart';

class LogDebugCubit extends LogCubitInterface<LogDebugState> {
  final GetLogsDebugInfo _getLogs;
  final ClearAllLogs _clearLogs;
  Timer? _debounceTimer;

  LogDebugCubit({
    required GetLogsDebugInfo getLogs,
    required ClearAllLogs clearLogs,
  })  : _getLogs = getLogs,
        _clearLogs = clearLogs,
        super(const LogDebugState());

  /// Loads logs based on current state filters.
  Future<void> loadLogs() async {
    emit(state.copyWith(status: LogDebugStatus.loading));

    final result = await _getLogs.execute(
      searchQuery: state.searchQuery,
      filterLevels: state.filterLevels,
      fromDate: state.fromDate,
      toDate: state.toDate,
      limit: state.logsLimit,
      sortOrder: state.sortOrder,
    );

    result.fold(
      (failure) => emit(state.copyWith(
        status: LogDebugStatus.failure,
        errorMessage: failure.message,
      )),
      (info) => emit(state.copyWith(
        status: LogDebugStatus.success,
        logs: info.logs,
        logsCount: info.totalCount,
      )),
    );
  }

  /// Sets the log level filters (replaces all).
  Future<void> setFilterLevels(Set<LogFilter> levels) async {
    if (state.filterLevels == levels) return;
    emit(state.copyWith(filterLevels: levels));
    await loadLogs();
  }

  /// Toggles a single log level filter.
  Future<void> toggleFilterLevel(LogFilter level) async {
    final newLevels = Set<LogFilter>.from(state.filterLevels);
    if (newLevels.contains(level)) {
      newLevels.remove(level);
    } else {
      newLevels.add(level);
    }
    emit(state.copyWith(filterLevels: newLevels));
    await loadLogs();
  }

  /// Sets the sort order.
  Future<void> setSortOrder(LogSortOrder order) async {
    emit(state.copyWith(sortOrder: order));
    await loadLogs();
  }

  /// Sets the start date filter.
  Future<void> setFromDate(DateTime? date) async {
    DateTime? newToDate = state.toDate;
    String? errorMsg;

    // Validate end date is after start date
    if (date != null && newToDate != null && date.isAfter(newToDate)) {
      newToDate = null;
      errorMsg = 'End date reset because it was before start date.';
    }

    emit(state.copyWith(
      fromDate: () => date,
      toDate: () => newToDate,
      errorMessage: errorMsg,
    ));

    await loadLogs();
  }

  /// Sets the end date filter.
  Future<void> setToDate(DateTime? date) async {
    // Validate end date is not before start date
    if (date != null &&
        state.fromDate != null &&
        date.isBefore(state.fromDate!)) {
      emit(state.copyWith(
        errorMessage: 'End date cannot be before start date.',
      ));
      return;
    }

    emit(state.copyWith(toDate: () => date));
    await loadLogs();
  }

  /// Sets the log limit with debounce.
  Future<void> setLogLimit(dynamic value) async {
    int? parsed;
    if (value is int) {
      parsed = value;
    } else if (value is String) {
      parsed = int.tryParse(value.trim());
    } else if (value is double) {
      parsed = value.toInt();
    }

    if (parsed == null || parsed <= 0) {
      emit(state.copyWith(
        errorMessage: 'Limit must be a positive number.',
      ));
      return;
    }

    emit(state.copyWith(logsLimit: parsed));

    // Debounce
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 1000), () {
      loadLogs();
    });
  }

  /// Sets the search query with debounce.
  Future<void> setSearchQuery(String query) async {
    final trimmed = query.trim();
    if (state.searchQuery == trimmed) return;

    emit(state.copyWith(searchQuery: trimmed));

    // Debounce
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 1000), () {
      loadLogs();
    });
  }

  /// Resets all filters to default values.
  Future<void> clearFilters() async {
    emit(const LogDebugState()); // Reset to initial defaults
    await loadLogs();
  }

  /// Clears all logs from the database.
  Future<void> clearLogs() async {
    emit(state.copyWith(status: LogDebugStatus.loading));

    final result = await _clearLogs(NoParams());

    result.fold(
      (failure) => emit(state.copyWith(
        status: LogDebugStatus.failure,
        errorMessage: failure.message,
      )),
      (_) async {
        emit(state.copyWith(
          status: LogDebugStatus.success,
          logs: [],
        ));
        // Reload (should be empty)
        await loadLogs();
      },
    );
  }

  @override
  Future<void> close() {
    _debounceTimer?.cancel();
    return super.close();
  }
}

