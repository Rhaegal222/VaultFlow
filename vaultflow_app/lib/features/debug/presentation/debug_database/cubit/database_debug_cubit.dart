import 'package:flutter/services.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/clear_database_table.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/clear_synced_data.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/execute_sql_query.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_database_header_counts.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_database_tables.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/get_table_data.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/reset_database.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/cubit/database_debug_state.dart';
import 'package:vaultflow_app/features/debug/domain/entities/database_debug_info.dart';

class DatabaseDebugCubit extends Cubit<DatabaseDebugState> {
  final GetDatabaseTables getDatabaseTables;
  final GetTableData getTableData;
  final ClearDatabaseTable clearDatabaseTable;
  final ExecuteSqlQuery executeSqlQuery;
  final GetDatabaseHeaderCounts getDatabaseHeaderCounts;
  final ClearSyncedData clearSyncedDataUseCase;
  final ResetDatabase resetDatabaseUseCase;

  DatabaseDebugCubit({
    required this.getDatabaseTables,
    required this.getTableData,
    required this.clearDatabaseTable,
    required this.executeSqlQuery,
    required this.getDatabaseHeaderCounts,
    required this.clearSyncedDataUseCase,
    required this.resetDatabaseUseCase,
  }) : super(DatabaseDebugInitial());

  // Current state variables
  String? _selectedTable;
  List<String>? _visibleColumns;
  int _pageIndex = 0;
  String _searchQuery = '';
  String? _statusFilter;

  Future<void> initialize() async {
    await loadTables();
    await loadHeaderCounts();
  }

  Future<void> loadHeaderCounts() async {
    final result = await getDatabaseHeaderCounts();
    result.fold(
      (failure) => emit(DatabaseDebugError(failure.message)),
      (counts) {
        if (state is DatabaseDebugLoaded) {
          final currentInfo = (state as DatabaseDebugLoaded).info;
          emit(DatabaseDebugLoaded(currentInfo.copyWith(
            marcatempoStartCount: counts['marcatempoStartCount'],
            marcatempoStopCount: counts['marcatempoStopCount'],
            posizioniCount: counts['posizioniCount'],
            giustificazioniCount: counts['giustificazioniCount'],
            errorLogCount: counts['errorLogCount'],
          )));
        }
      },
    );
  }

  Future<void> loadTables() async {
    emit(DatabaseDebugLoading());

    final result = await getDatabaseTables();

    result.fold(
      (failure) => emit(DatabaseDebugError(failure.message)),
      (tables) {
        if (state is DatabaseDebugLoaded) {
          final currentInfo = (state as DatabaseDebugLoaded).info;
          emit(DatabaseDebugLoaded(currentInfo.copyWith(tables: tables)));
        } else {
          // Initial load - just show tables without selecting one
          // We need to create a dummy info to hold tables
          // But wait, DatabaseDebugLoaded requires info.
          // If we are in Initial, we should transition to Loaded with empty data but with tables.
          emit(DatabaseDebugLoaded(DatabaseDebugInfo(tables: tables)));
        }
      },
    );
  }

  Future<void> selectTable(String? tableName) async {
    _selectedTable = tableName;
    _pageIndex = 0;
    _searchQuery = '';
    _statusFilter = null;
    _visibleColumns = null;

    if (tableName == null) {
      // Just reload tables to refresh counts/list but keep selection null
      await loadTables();
      return;
    }

    await loadTableData();
  }

  Future<void> loadTableData({bool append = false}) async {
    if (_selectedTable == null) return;

    if (!append) {
      emit(DatabaseDebugLoading());
    } else {
      if (state is DatabaseDebugLoaded) {
        emit(DatabaseDebugLoaded((state as DatabaseDebugLoaded).info,
            isLoadingMore: true));
      }
    }

    final result = await getTableData(
      tableName: _selectedTable!,
      visibleColumns: _visibleColumns,
      pageIndex: _pageIndex,
      searchQuery: _searchQuery,
      statusFilter: _statusFilter,
    );

    result.fold(
      (failure) => emit(DatabaseDebugError(failure.message)),
      (info) {
        if (state is DatabaseDebugLoaded) {
          final currentLoaded = state as DatabaseDebugLoaded;
          final currentInfo = currentLoaded.info;

          var newInfo = info.copyWith(
            marcatempoStartCount: currentInfo.marcatempoStartCount,
            marcatempoStopCount: currentInfo.marcatempoStopCount,
            posizioniCount: currentInfo.posizioniCount,
            giustificazioniCount: currentInfo.giustificazioniCount,
            errorLogCount: currentInfo.errorLogCount,
          );

          if (append) {
            newInfo = newInfo.copyWith(
              rows: [...currentInfo.rows, ...info.rows],
            );
          }

          emit(DatabaseDebugLoaded(newInfo));
        } else {
          emit(DatabaseDebugLoaded(info));
        }
      },
    );
  }

  Future<void> setSearchQuery(String query) async {
    _searchQuery = query.trim();
    _pageIndex = 0;
    await loadTableData();
  }

  Future<void> setStatusFilter(String? status) async {
    _statusFilter = (_statusFilter == status) ? null : status;
    _pageIndex = 0;
    await loadTableData();
  }

  Future<void> updateVisibleColumns(List<String> columns) async {
    _visibleColumns = columns;
    await loadTableData();
  }

  Future<void> nextPage() async {
    if (state is DatabaseDebugLoaded) {
      final loaded = state as DatabaseDebugLoaded;
      if (loaded.canGoNext && !loaded.isLoadingMore) {
        _pageIndex++;
        await loadTableData(append: true);
      }
    }
  }

  Future<void> previousPage() async {
    // Not used in infinite scroll
  }

  Future<void> clearTable(String tableName) async {
    emit(DatabaseDebugTableClearing());

    final result = await clearDatabaseTable(tableName);

    result.fold(
      (failure) => emit(DatabaseDebugError(failure.message)),
      (_) async {
        emit(DatabaseDebugTableCleared(tableName));
        // Reload tables and current table data
        await loadTables();
        await loadHeaderCounts();
        if (_selectedTable == tableName) {
          _pageIndex = 0;
          await loadTableData();
        }
      },
    );
  }

  Future<void> executeQuery(String sql) async {
    emit(DatabaseDebugLoading());

    final result = await executeSqlQuery(sql);

    result.fold(
      (failure) => emit(DatabaseDebugError(failure.message)),
      (results) async {
        // After executing query, reload tables
        await loadTables();
        await loadHeaderCounts();
        if (_selectedTable != null) {
          _pageIndex = 0;
          await loadTableData();
        }
      },
    );
  }

  Future<void> clearSyncedData() async {
    emit(DatabaseDebugLoading());
    final result = await clearSyncedDataUseCase();
    result.fold(
      (failure) => emit(DatabaseDebugError(failure.message)),
      (_) async {
        await loadTables();
        await loadHeaderCounts();
        if (_selectedTable != null) {
          _pageIndex = 0;
          await loadTableData();
        }
      },
    );
  }

  Future<void> resetDatabase() async {
    emit(DatabaseDebugLoading());
    final result = await resetDatabaseUseCase();
    result.fold(
      (failure) => emit(DatabaseDebugError(failure.message)),
      (_) async {
        await loadTables();
        await loadHeaderCounts();
        if (_selectedTable != null) {
          _pageIndex = 0;
          await loadTableData();
        }
      },
    );
  }

  Future<String?> exportData() async {
    if (state is! DatabaseDebugLoaded) return 'Dati non caricati';
    final info = (state as DatabaseDebugLoaded).info;
    if (info.rows.isEmpty) return 'Nessun dato da esportare';
    if (info.visibleColumns.isEmpty) return 'Nessuna colonna visibile';

    try {
      final csv = StringBuffer();
      // Header
      csv.writeln(info.visibleColumns.join(','));

      // Rows
      for (final row in info.rows) {
        final values = info.visibleColumns.map((key) {
          final value = row[key];
          final str = value?.toString() ?? '';
          // Escape commas and quotes
          return str.contains(',') || str.contains('"')
              ? '"${str.replaceAll('"', '""')}"'
              : str;
        });
        csv.writeln(values.join(','));
      }

      await Clipboard.setData(ClipboardData(text: csv.toString()));
      return null; // Success
    } catch (e) {
      return 'Errore export CSV: $e';
    }
  }

  void clearFilters() {
    _searchQuery = '';
    _statusFilter = null;
    _pageIndex = 0;
    loadTableData();
  }
}

