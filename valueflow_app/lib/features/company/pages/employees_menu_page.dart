import 'package:flutter/material.dart';
import 'package:vaultflow/app/routing/generated/routing_tree.g.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';
import 'package:vaultflow/common/widgets/scaffolds/smart_menu_scaffold.dart';
import 'package:vaultflow/common/widgets/theme/colors/feature_colors.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class EmployeesMenuPage extends StatelessWidget {
  const EmployeesMenuPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return SmartMenuScaffold(
      title: l10n.company_employees_title,
      groups: [
        [
          MenuAction(
            icon: PhosphorIcons.shieldCheck(PhosphorIconsStyle.light),
            label: l10n.company_employees_permissions_label,
            subtitle: l10n.company_employees_permissions_subtitle,
            color: FeatureColors.getColorFor('blue', 1),
            route: Routes.companyEmployeesPermissions,
          ),
        ],
      ],
    );
  }
}
