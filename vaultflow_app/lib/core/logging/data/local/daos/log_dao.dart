import 'dart:convert';
import 'package:drift/drift.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/logging/data/local/tables/logs_table.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';

part 'log_dao.g.dart';

@DriftAccessor(tables: [LogsTable])
class LogDao extends DatabaseAccessor<AppDatabase> with _$LogDaoMixin {
  LogDao(super.db);

  Future<void> insertLog(LogEntry entry) async {
    await into(logsTable).insert(LogsTableCompanion.insert(
      message: entry.message,
      level: entry.level.name,
      timestamp: entry.timestamp,
      error: Value(entry.error?.toString()),
      stackTrace: Value(entry.stackTrace?.toString()),
      loggerName: Value(entry.loggerName),
      category: Value(entry.category),
      origin: Value(entry.origin.name),
      workerName: Value(entry.workerName),
      correlationId: Value(entry.correlationId),
      data: Value(entry.data != null ? jsonEncode(entry.data) : null),
    ));
  }

  /// Insert multiple logs in a single batch for performance
  Future<void> insertBatch(List<LogEntry> entries) async {
    if (entries.isEmpty) return;

    await batch((batch) {
      for (final entry in entries) {
        batch.insert(
          logsTable,
          LogsTableCompanion.insert(
            message: entry.message,
            level: entry.level.name,
            timestamp: entry.timestamp,
            error: Value(entry.error?.toString()),
            stackTrace: Value(entry.stackTrace?.toString()),
            loggerName: Value(entry.loggerName),
            category: Value(entry.category),
            origin: Value(entry.origin.name),
            workerName: Value(entry.workerName),
            correlationId: Value(entry.correlationId),
            data: Value(entry.data != null ? jsonEncode(entry.data) : null),
          ),
        );
      }
    });
  }

  Future<void> deleteOlderThan(DateTime date) async {
    await (delete(logsTable)
          ..where((t) => t.timestamp.isSmallerThanValue(date)))
        .go();
  }

  Stream<List<LogEntry>> watchLogs() {
    return select(logsTable).watch().map((rows) {
      return rows.map((row) => _mapRowToLogEntry(row)).toList();
    });
  }

  Future<List<LogEntry>> getLogs({
    int? limit,
    String? level,
    String? orderBy,
  }) async {
    final query = select(logsTable);

    if (level != null) {
      query.where((t) => t.level.equals(level));
    }

    if (orderBy != null) {
      if (orderBy.contains('ASC')) {
        query.orderBy([
          (t) => OrderingTerm(expression: t.timestamp, mode: OrderingMode.asc)
        ]);
      } else {
        query.orderBy([
          (t) => OrderingTerm(expression: t.timestamp, mode: OrderingMode.desc)
        ]);
      }
    } else {
      query.orderBy([
        (t) => OrderingTerm(expression: t.timestamp, mode: OrderingMode.desc)
      ]);
    }

    if (limit != null) {
      query.limit(limit);
    }

    final rows = await query.get();
    return rows.map((row) => _mapRowToLogEntry(row)).toList();
  }

  LogEntry _mapRowToLogEntry(LogEntryData row) {
    return LogEntry(
      id: row.id,
      message: row.message,
      level: LogLevel.values.firstWhere(
        (e) => e.name == row.level,
        orElse: () => LogLevel.info,
      ),
      timestamp: row.timestamp,
      error: row.error,
      stackTrace: row.stackTrace != null
          ? StackTrace.fromString(row.stackTrace!)
          : null,
      loggerName: row.loggerName,
      category: row.category,
      origin: LogOrigin.values.firstWhere(
        (e) => e.name == row.origin,
        orElse: () => LogOrigin.app,
      ),
      workerName: row.workerName,
      correlationId: row.correlationId,
      data: row.data != null ? jsonDecode(row.data!) : null,
    );
  }

  Future<int> countLogs() async {
    final countExp = logsTable.id.count();
    final query = selectOnly(logsTable)..addColumns([countExp]);
    final result = await query.map((row) => row.read(countExp)).getSingle();
    return result ?? 0;
  }

  Future<int> deleteAllLogs() async {
    return await delete(logsTable).go();
  }

  Future<List<LogEntry>> getAllLogs() {
    return getLogs();
  }

  Future<List<LogEntry>> getLogsByWorker(String workerName) async {
    final rows = await (select(logsTable)
          ..where((t) => t.workerName.equals(workerName))
          ..orderBy([
            (t) =>
                OrderingTerm(expression: t.timestamp, mode: OrderingMode.desc),
          ]))
        .get();
    return rows.map((row) => _mapRowToLogEntry(row)).toList();
  }

  Future<void> deleteLogsByWorker(String workerName) async {
    await (delete(logsTable)..where((t) => t.workerName.equals(workerName)))
        .go();
  }

  Future<void> deleteLogsByOrigin(LogOrigin origin) async {
    await (delete(logsTable)..where((t) => t.origin.equals(origin.name))).go();
  }

  Future<List<LogEntry>> getLogsByOrigin(LogOrigin origin) async {
    final rows = await (select(logsTable)
          ..where((t) => t.origin.equals(origin.name))
          ..orderBy([
            (t) =>
                OrderingTerm(expression: t.timestamp, mode: OrderingMode.desc),
          ]))
        .get();
    return rows.map((row) => _mapRowToLogEntry(row)).toList();
  }
}

