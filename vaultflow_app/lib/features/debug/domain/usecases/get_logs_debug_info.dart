import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/logging/domain/repositories/log_repository.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_filter.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_sort_order_enum.dart';
import 'package:vaultflow_app/features/debug/domain/entities/log_debug_info.dart';

/// Use case for getting logs with debug info (filtering, sorting, etc.)
class GetLogsDebugInfo {
  final LogRepository _repository;

  GetLogsDebugInfo(this._repository);

  Future<Either<Failure, LogDebugInfo>> execute({
    String? searchQuery,
    Set<LogFilter>? filterLevels,
    DateTime? fromDate,
    DateTime? toDate,
    int? limit,
    LogSortOrder? sortOrder,
  }) async {
    try {
      // Get all logs from repository (we'll filter in memory)
      var logs = await _repository.getLogs(
        from: fromDate,
      );

      // Filter by selected levels if any are specified
      if (filterLevels != null && filterLevels.isNotEmpty) {
        // Map LogFilter to LogLevel names for comparison
        // Note: LogFilter.warn maps to LogLevel.warning
        final levelNames = filterLevels
            .map((f) {
              switch (f) {
                case LogFilter.debug:
                  return 'debug';
                case LogFilter.info:
                  return 'info';
                case LogFilter.warn:
                  return 'warning'; // LogLevel uses 'warning', not 'warn'
                case LogFilter.error:
                  return 'error';
                case LogFilter.all:
                  return null; // Should not happen as 'all' is filtered out
              }
            })
            .whereType<String>()
            .toSet();
        logs =
            logs.where((log) => levelNames.contains(log.level.name)).toList();
      }

      // Apply search query filter if provided
      if (searchQuery != null && searchQuery.isNotEmpty) {
        logs = logs.where((log) {
          final query = searchQuery.toLowerCase();
          return log.message.toLowerCase().contains(query);
        }).toList();
      }

      // Apply to date filter
      if (toDate != null) {
        logs = logs.where((log) => !log.timestamp.isAfter(toDate)).toList();
      }

      // Sort logs
      final order = sortOrder ?? LogSortOrder.dateDesc;
      logs.sort((a, b) {
        final comparison = a.timestamp.compareTo(b.timestamp);
        return order == LogSortOrder.dateAsc ? comparison : -comparison;
      });

      // Apply limit
      if (limit != null && limit > 0 && limit < logs.length) {
        logs = logs.take(limit).toList();
      }

      return Right(LogDebugInfo(
        logs: logs,
        totalCount: logs.length,
      ));
    } catch (e) {
      return Left(CacheFailure('Failed to get logs: $e'));
    }
  }
}

