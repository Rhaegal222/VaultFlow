import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

enum LogSortOrder {
  dateDesc,
  dateAsc;

  String get label => switch (this) {
        dateDesc => 'Data (più recente)',
        dateAsc => 'Data (più vecchia)',
      };

  IconData get icon => switch (this) {
        dateDesc => PhosphorIcons.arrowDown(PhosphorIconsStyle.light),
        dateAsc => PhosphorIcons.arrowUp(PhosphorIconsStyle.light),
      };

  Color get color => switch (this) {
        dateDesc || dateAsc => Colors.blue,
      };

  /// Per ordinare nel database
  String toSql() => switch (this) {
        dateDesc => 'timestamp DESC',
        dateAsc => 'timestamp ASC',
      };
}
