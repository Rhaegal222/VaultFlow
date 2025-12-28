// lib/features/debug/domain/entities/database_debug_info.dart

import 'package:equatable/equatable.dart';

/// Entity representing database table metadata
class DbTableInfo extends Equatable {
  final String name;
  final int rowCount;

  const DbTableInfo({
    required this.name,
    required this.rowCount,
  });

  @override
  List<Object?> get props => [name, rowCount];
}

/// Entity representing database debug state with tables and filters
class DatabaseDebugInfo extends Equatable {
  final List<DbTableInfo> tables;
  final String? selectedTable;
  final List<Map<String, dynamic>> rows;
  final List<String> allColumns;
  final List<String> visibleColumns;
  final int totalCount;
  final int visibleCount;
  final int pageIndex;
  final String searchQuery;
  final String? statusFilter;
  final List<String> availableStatuses;
  final int marcatempoStartCount;
  final int marcatempoStopCount;
  final int posizioniCount;
  final int giustificazioniCount;
  final int errorLogCount;

  const DatabaseDebugInfo({
    required this.tables,
    this.selectedTable,
    this.rows = const [],
    this.allColumns = const [],
    this.visibleColumns = const [],
    this.totalCount = 0,
    this.visibleCount = 0,
    this.pageIndex = 0,
    this.searchQuery = '',
    this.statusFilter,
    this.availableStatuses = const [],
    this.marcatempoStartCount = 0,
    this.marcatempoStopCount = 0,
    this.posizioniCount = 0,
    this.giustificazioniCount = 0,
    this.errorLogCount = 0,
  });

  bool get hasSelectedTable => selectedTable != null;
  bool get hasRows => rows.isNotEmpty;

  DatabaseDebugInfo copyWith({
    List<DbTableInfo>? tables,
    String? selectedTable,
    List<Map<String, dynamic>>? rows,
    List<String>? allColumns,
    List<String>? visibleColumns,
    int? totalCount,
    int? visibleCount,
    int? pageIndex,
    String? searchQuery,
    String? statusFilter,
    List<String>? availableStatuses,
    int? marcatempoStartCount,
    int? marcatempoStopCount,
    int? posizioniCount,
    int? giustificazioniCount,
    int? errorLogCount,
  }) {
    return DatabaseDebugInfo(
      tables: tables ?? this.tables,
      selectedTable: selectedTable ?? this.selectedTable,
      rows: rows ?? this.rows,
      allColumns: allColumns ?? this.allColumns,
      visibleColumns: visibleColumns ?? this.visibleColumns,
      totalCount: totalCount ?? this.totalCount,
      visibleCount: visibleCount ?? this.visibleCount,
      pageIndex: pageIndex ?? this.pageIndex,
      searchQuery: searchQuery ?? this.searchQuery,
      statusFilter: statusFilter ?? this.statusFilter,
      availableStatuses: availableStatuses ?? this.availableStatuses,
      marcatempoStartCount: marcatempoStartCount ?? this.marcatempoStartCount,
      marcatempoStopCount: marcatempoStopCount ?? this.marcatempoStopCount,
      posizioniCount: posizioniCount ?? this.posizioniCount,
      giustificazioniCount: giustificazioniCount ?? this.giustificazioniCount,
      errorLogCount: errorLogCount ?? this.errorLogCount,
    );
  }

  @override
  List<Object?> get props => [
        tables,
        selectedTable,
        rows,
        allColumns,
        visibleColumns,
        totalCount,
        visibleCount,
        pageIndex,
        searchQuery,
        statusFilter,
        availableStatuses,
        marcatempoStartCount,
        marcatempoStopCount,
        posizioniCount,
        giustificazioniCount,
        errorLogCount,
      ];
}
