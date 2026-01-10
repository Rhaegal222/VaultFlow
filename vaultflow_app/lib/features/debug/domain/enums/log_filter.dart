import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';

enum LogFilter {
  all('all'),
  debug('DEBUG'),
  info('INFO'),
  warn('WARN'),
  error('ERROR');

  const LogFilter(this.value);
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
        all => FeatureColors.getColorFor('blue', 2),
        debug => FeatureColors.getColorFor('purple', 2),
        info => FeatureColors.getColorFor('blue', 2),
        warn => FeatureColors.getColorFor('orange', 2),
        error => FeatureColors.getColorFor('red', 2),
      };

  /// Per filtrare nel database
  String? get dbValue => this == all ? null : value;
}

