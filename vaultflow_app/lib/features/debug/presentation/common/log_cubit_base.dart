import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_filter.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_sort_order_enum.dart';

abstract class LogStateInterface {
  String get searchQuery;
  Set<LogFilter> get filterLevels;
  LogSortOrder get sortOrder;
  DateTime? get fromDate;
  DateTime? get toDate;
  int get logsLimit;
  bool get hasActiveFilters;

  // Status check helper
  bool get isSuccess;
}

abstract class LogCubitInterface<State extends LogStateInterface>
    extends Cubit<State> {
  LogCubitInterface(super.initialState);

  void setSearchQuery(String query);
  void setFilterLevels(Set<LogFilter> levels);
  void setSortOrder(LogSortOrder order);
  void setFromDate(DateTime? date);
  void setToDate(DateTime? date);
  void setLogLimit(int limit);
  void clearFilters();
  Future<void> clearLogs();
}

