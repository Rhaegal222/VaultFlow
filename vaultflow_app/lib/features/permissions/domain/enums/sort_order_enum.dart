import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

enum PermissionSortOrder {
  dateDesc,
  dateAsc,
  employeeAsc,
  employeeDesc;

  String get label => switch (this) {
        dateDesc => 'Data (più recente)',
        dateAsc => 'Data (più vecchia)',
        employeeAsc => 'Dipendente (A-Z)',
        employeeDesc => 'Dipendente (Z-A)',
      };

  IconData get icon => switch (this) {
        dateDesc => PhosphorIcons.arrowDown(PhosphorIconsStyle.light),
        dateAsc => PhosphorIcons.arrowUp(PhosphorIconsStyle.light),
        employeeAsc => PhosphorIcons.sortAscending(PhosphorIconsStyle.light),
        employeeDesc => PhosphorIcons.sortDescending(PhosphorIconsStyle.light),
      };

  Color get color => switch (this) {
        dateDesc || dateAsc => Colors.blue,
        employeeAsc || employeeDesc => Colors.purple,
      };

  String toApiString() => switch (this) {
        dateDesc => 'date_desc',
        dateAsc => 'date_asc',
        employeeAsc => 'employee_asc',
        employeeDesc => 'employee_desc',
      };
}
