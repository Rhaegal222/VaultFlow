import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/base_tile_control.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_level.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_logs/widgets/log_details_sheet.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class LogEntryTile extends StatelessWidget {
  final LogEntry log;

  const LogEntryTile({
    super.key,
    required this.log,
  });

  bool get _isHttpLog =>
      log.category == 'HTTP' &&
      log.data != null &&
      log.data!.containsKey('request');

  @override
  Widget build(BuildContext context) {
    final config = _getLevelConfig(_getLevel(log), context);

    return BaseTileControl(
      label: _buildTitle(),
      subtitle: _buildSubtitle(),
      icon: config.icon,
      color: config.color,
      onTap: () => LogDetailsSheet.show(context: context, log: log),
    );
  }

  LogLevel _getLevel(LogEntry log) => log.level;

  _LevelConfig _getLevelConfig(LogLevel level, BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    switch (level) {
      case LogLevel.debug:
        return _LevelConfig(
            PhosphorIcons.bug(PhosphorIconsStyle.light), Colors.green);
      case LogLevel.info:
        return _LevelConfig(
            PhosphorIcons.info(PhosphorIconsStyle.light), Colors.blue);
      case LogLevel.warning:
        return _LevelConfig(
            PhosphorIcons.warning(PhosphorIconsStyle.light), Colors.orange);
      case LogLevel.error:
        return _LevelConfig(
            PhosphorIcons.xCircle(PhosphorIconsStyle.light), cs.error);
      case LogLevel.fatal:
        return _LevelConfig(
            PhosphorIcons.skull(PhosphorIconsStyle.fill), cs.error);
    }
  }

  String _buildTitle() {
    final timestamp = DateFormat('HH:mm:ss').format(log.timestamp);
    final tag = log.tag ?? log.category ?? log.loggerName ?? 'System';
    return '[$tag] $timestamp';
  }

  String _buildSubtitle() {
    if (_isHttpLog) {
      final request = log.data!['request'] as Map<String, dynamic>?;
      final uri = request?['uri']?.toString() ?? '';
      try {
        final parsedUri = Uri.parse(uri);
        return '${request?['method'] ?? 'GET'} ${parsedUri.path}';
      } catch (_) {
        return uri;
      }
    }

    final message = log.message;
    if (message.length > 80) {
      return '${message.substring(0, 80)}...';
    }
    return message;
  }
}

class _LevelConfig {
  final IconData icon;
  final Color color;

  const _LevelConfig(this.icon, this.color);
}

