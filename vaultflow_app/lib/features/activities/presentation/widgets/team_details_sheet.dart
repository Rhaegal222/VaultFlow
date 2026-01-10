import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/features/activities/domain/entities/employee.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/employee_detail_sheet.dart';
import 'package:vaultflow_app/features/auth/data/models/employee_model.dart';

/// Detail sheet for viewing team members
/// Opens as a sub-sheet from the activity details
/// Supports back navigation to parent sheet
class TeamDetailsSheet extends StatelessWidget {
  final List<Employee> employees;
  final String? title;
  final VoidCallback? onBack;
  final int? responsibleId;

  const TeamDetailsSheet({
    super.key,
    required this.employees,
    this.title,
    this.onBack,
    this.responsibleId,
  });

  /// Show this sheet with back navigation support
  static Future<void> show(
    BuildContext context, {
    required List<Employee> employees,
    String? title,
    VoidCallback? onBack,
    int? responsibleId,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (context) => TeamDetailsSheet(
        employees: employees,
        title: title,
        onBack: onBack,
        responsibleId: responsibleId,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: title ?? context.l10n.activities_team,
      onBack: onBack,
      children: employees.map(
        (employee) {
          String indicators = '';
          if (employee is EmployeeModel) {
            indicators = employee.statusSuffix;
          }

          return StandardSelector(
            label: context.l10n.activities_employee,
            value: "${employee.fullName.toUpperCase()}$indicators",
            subtitle: employee.email,
            icon: PhosphorIcons.user(PhosphorIconsStyle.light),
            isSelected: false,
            trailing: Icon(
              PhosphorIcons.caretRight(PhosphorIconsStyle.light),
              size: 18,
              color: Theme.of(context).colorScheme.onSurfaceVariant,
            ),
            onTap: () {
              final capturedEmployee = employee;
              final role = context.l10n.activities_employee;

              // Dismiss current sheet and open detail
              // We use the parent context logic if needed, but here we are inside the sheet.
              // Ideally we stack it or replace it.
              // Since we have onBack support in EmployeeDetailSheet, we can push it.

              // However, our sheet system might use replacement.
              // Let's use the static show method which uses SheetScaffold.showSheet.
              // To support "Back", we pass an onBack callback that re-opens THIS sheet.

              final capturedResponsibleId = responsibleId;
              final capturedEmployees = employees;
              final capturedTitle = title;
              final capturedParentOnBack = onBack;

              SheetScaffold.replaceSheet(
                context: context,
                showNext: (safeContext) {
                  EmployeeDetailSheet.show(
                    safeContext,
                    employee: capturedEmployee,
                    role: role,
                    onBack: () => TeamDetailsSheet.show(
                      safeContext,
                      employees: capturedEmployees,
                      title: capturedTitle,
                      responsibleId: capturedResponsibleId,
                      onBack: capturedParentOnBack,
                    ),
                  );
                },
              );
            },
          );
        },
      ).toList(),
    );
  }
}

