// lib/features/debug/presentation/widgets/log_grouped_list.dart

import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/containers/section.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_logs/widgets/log_entry_tile.dart';

class LogGroupedList {
  static List<Widget> buildGroups(
    BuildContext context,
    List<LogEntry> logs,
  ) {
    if (logs.isEmpty) return [];

    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final groupedLogs = _groupLogs(context, logs);

    return groupedLogs
        .map((section) {
          return <Widget>[
            Text(
              section.title?.toUpperCase() ?? '',
              style: tt.labelMedium?.copyWith(
                color: cs.primary,
                fontWeight: FontWeight.bold,
                letterSpacing: 1.0,
              ),
            ),
            ...section.items.map((log) => LogEntryTile(log: log)),
          ];
        })
        .expand((element) => element)
        .toList();
  }

  // Also provide TiledPageScaffold compatible group list
  static List<List<Widget>> buildTiledGroups(
    BuildContext context,
    List<LogEntry> logs,
  ) {
    if (logs.isEmpty) return [];

    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final groupedLogs = _groupLogs(context, logs);

    return groupedLogs.map((section) {
      return <Widget>[
        Text(
          section.title?.toUpperCase() ?? '',
          style: tt.labelMedium?.copyWith(
            color: cs.primary,
            fontWeight: FontWeight.bold,
            letterSpacing: 1.0,
          ),
        ),
        ...section.items.map((log) => LogEntryTile(log: log)),
      ];
    }).toList();
  }

  static List<Section<LogEntry>> _groupLogs(
      BuildContext context, List<LogEntry> logs) {
    final groups = <String, List<LogEntry>>{};

    for (final log in logs) {
      final date = log.timestamp;
      final key = _formatDate(context, date);
      groups.putIfAbsent(key, () => []).add(log);
    }

    return groups.entries.map((entry) {
      return Section<LogEntry>(
        title: entry.key,
        items: entry.value,
      );
    }).toList();
  }

  static String _formatDate(BuildContext context, DateTime date) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final yesterday = today.subtract(const Duration(days: 1));
    final checkDate = DateTime(date.year, date.month, date.day);

    if (checkDate == today) {
      return context.l10n.debug_dateToday;
    } else if (checkDate == yesterday) {
      return context.l10n.debug_dateYesterday;
    } else {
      return '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year}';
    }
  }
}

