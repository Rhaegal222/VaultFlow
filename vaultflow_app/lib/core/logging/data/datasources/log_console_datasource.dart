import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';

class LogConsoleDataSource {
  Future<void> log(LogEntry entry) async {
    final color = _getLevelColor(entry.level);
    final reset = '\x1B[0m';

    // Format: [TIME] [LEVEL] [CLASS] MESSAGE
    final time =
        entry.timestamp.toIso8601String().split('T')[1].substring(0, 8);
    final levelStr = entry.level.name.toUpperCase().padRight(5);

    // Class/Tag/Category
    String className = '';
    if (entry.loggerName != null) {
      className = '[${entry.loggerName}] ';
    } else if (entry.tag != null) {
      className = '[${entry.tag}] ';
    } else if (entry.category != null) {
      className = '[${entry.category}] ';
    } else if (entry.origin == LogOrigin.worker) {
      className = '[WORKER:${entry.workerName ?? "?"}] ';
    } else {
      className = '[APP] ';
    }

    // Icon from data
    String icon = '';
    if (entry.data != null && entry.data!.containsKey('icon')) {
      icon = '${entry.data!['icon']} ';
    }

    final logMessage =
        '$color[$time] [$levelStr] $icon$className${entry.message}$reset';

    // Use debugPrint to avoid truncation on Android
    debugPrint(logMessage);

    if (entry.error != null) {
      debugPrint('$color  Error: ${entry.error}$reset');
    }
    if (entry.stackTrace != null) {
      debugPrint('$color  Stack: ${entry.stackTrace}$reset');
    }
  }

  String _getLevelColor(LogLevel level) {
    // ANSI Colors
    switch (level) {
      case LogLevel.debug:
        return '\x1B[36m'; // Cyan
      case LogLevel.info:
        return '\x1B[32m'; // Green
      case LogLevel.warning:
        return '\x1B[33m'; // Yellow
      case LogLevel.error:
        return '\x1B[31m'; // Red
      case LogLevel.fatal:
        return '\x1B[35m'; // Magenta
    }
  }
}

