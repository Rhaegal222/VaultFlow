import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

enum LogTag {
  all('all', 'Tutti'),
  auth('AuthService', 'Autenticazione'),
  api('ApiService', 'API'),
  database('Database', 'Database'),
  worker('Worker', 'Worker'),
  observer('Observer', 'Observer'),
  system('System', 'Sistema'),
  ui('UI', 'Interfaccia');

  const LogTag(this.value, this.label);
  final String value;
  final String label;

  IconData get icon => switch (this) {
        all => PhosphorIcons.list(PhosphorIconsStyle.light),
        auth => PhosphorIcons.userCircle(PhosphorIconsStyle.light),
        api => PhosphorIcons.globe(PhosphorIconsStyle.light),
        database => PhosphorIcons.database(PhosphorIconsStyle.light),
        worker => PhosphorIcons.gear(PhosphorIconsStyle.light),
        observer => PhosphorIcons.eye(PhosphorIconsStyle.light),
        system => PhosphorIcons.cpu(PhosphorIconsStyle.light),
        ui => PhosphorIcons.layout(PhosphorIconsStyle.light),
      };

  Color get color => switch (this) {
        all => Colors.blue,
        auth => Colors.green,
        api => Colors.orange,
        database => Colors.purple,
        worker => Colors.teal,
        observer => Colors.indigo,
        system => Colors.red,
        ui => Colors.pink,
      };
}
