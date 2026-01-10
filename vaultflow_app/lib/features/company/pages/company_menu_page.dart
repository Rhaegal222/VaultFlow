import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/extensions/widget_policy_extension.dart';
import 'package:vaultflow_app/common/pages/access_denied_page.dart';
import 'package:vaultflow_app/common/widgets/scaffolds/smart_menu_scaffold.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/app/constants/app_permissions.dart';
import 'package:vaultflow_app/features/auth/domain/entities/policy.dart';

class CompanyMenuPage extends StatelessWidget {
  const CompanyMenuPage({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return SmartMenuScaffold(
      groups: [
        [
          MenuAction(
            icon: PhosphorIcons.user(PhosphorIconsStyle.light),
            label: l10n.company_menu_employees_label,
            subtitle: l10n.company_menu_employees_subtitle,
            color: FeatureColors.getColorFor('blue', 1),
            route: Routes.companyEmployees,
            policy: AnyPolicy([
              PermissionPolicy(
                  AppPermissions.permessiDipendenti.createAssegnato),
              PermissionPolicy(
                  AppPermissions.permessiDipendenti.supervisionare),
            ]),
          ),
          MenuAction(
            icon: Icons.event_note_outlined,
            label: l10n.company_menu_activities_label,
            subtitle: l10n.company_menu_activities_subtitle,
            color: FeatureColors.getColorFor('teal', 1),
            route: Routes.companyActivities,
            policy:
                PermissionPolicy(AppPermissions.pianificazioneAttivita.read),
          ),
        ],
        [
          MenuAction(
            icon: Icons.sticky_note_2_outlined,
            label: l10n.company_menu_notes_label,
            subtitle: l10n.company_menu_notes_subtitle,
            color: FeatureColors.getColorFor('purple', 1),
            route: Routes.companyCompanyNotes,
            policy: PermissionPolicy(AppPermissions.debug.read),
          ),
          MenuAction(
            icon: PhosphorIcons.invoice(PhosphorIconsStyle.light),
            label: l10n.company_menu_payments_label,
            subtitle: l10n.company_menu_payments_subtitle,
            color: FeatureColors.getColorFor('green', 1),
            route: Routes.companyCompanyPayments,
            policy: PermissionPolicy(AppPermissions.debug.read),
          ),
        ],
        [
          MenuAction(
            icon: PhosphorIcons.calendarPlus(PhosphorIconsStyle.light),
            label: l10n.company_menu_deadlines_label,
            subtitle: l10n.company_menu_deadlines_subtitle,
            color: FeatureColors.getColorFor('orange', 1),
            route: Routes.companyCompanyDeadlines,
            policy: PermissionPolicy(AppPermissions.debug.read),
          ),
        ],
      ],
    ).withPermission(
      AppPermissions.menu.readAzienda,
      fallback: const AccessDeniedPage(),
    );
  }
}

