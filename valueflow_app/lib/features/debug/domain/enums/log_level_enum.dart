import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

enum LogLevel {
  all('all'),
  debug('DEBUG'),
  info('INFO'),
  warn('WARN'),
  error('ERROR');

  const LogLevel(this.value);
  final String value;

  String get label => switch (this) {
        all => 'Tutti',
        debug => 'Debug',
        info => 'Info',
        warn => 'Warning',
        error => 'Error',
      };

  IconData get icon => switch (this) {
        all => PhosphorIcons.list(PhosphorIconsStyle.light),
        debug => PhosphorIcons.bug(PhosphorIconsStyle.light),
        info => PhosphorIcons.info(PhosphorIconsStyle.light),
        warn => PhosphorIcons.warning(PhosphorIconsStyle.light),
        error => PhosphorIcons.warningCircle(PhosphorIconsStyle.light),
      };

  Color get color => switch (this) {
        all => Colors.blue,
        debug => Colors.purple,
        info => Colors.blue,
        warn => Colors.orange,
        error => Colors.red,
      };

  /// Per filtrare nel database
  String? get dbValue => this == all ? null : value;
}
