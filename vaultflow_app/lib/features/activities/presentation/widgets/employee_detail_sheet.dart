import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/extensions/string_extension.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/features/activities/domain/entities/employee.dart';

/// Detail sheet for viewing a single employee/responsible
/// Opens as a sub-sheet with contact actions (call, email)
/// Supports back navigation to parent sheet
class EmployeeDetailSheet extends StatelessWidget {
  final Employee employee;
  final String? role; // e.g., "Responsabile", "Team Member"
  final VoidCallback? onBack;

  const EmployeeDetailSheet({
    super.key,
    required this.employee,
    this.role,
    this.onBack,
  });

  /// Show this sheet with back navigation support
  static Future<void> show(
    BuildContext context, {
    required Employee employee,
    String? role,
    VoidCallback? onBack,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (context) => EmployeeDetailSheet(
        employee: employee,
        role: role,
        onBack: onBack,
      ),
    );
  }

  // Reserved for future use when Employee entity includes phone
  // ignore: unused_element
  Future<void> _launchPhone(String? phone) async {
    if (phone == null || phone.isEmpty) return;
    final uri = Uri(scheme: 'tel', path: phone);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  Future<void> _launchEmail(String? email) async {
    if (email == null || email.isEmpty) return;
    final uri = Uri(scheme: 'mailto', path: email);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  @override
  Widget build(BuildContext context) {
    final cs = Theme.of(context).colorScheme;

    return SheetScaffold(
      // User requested role as title
      title: role ?? context.l10n.activities_details,
      onBack: onBack,
      children: [
        // Avatar and role header
        _buildHeader(context, cs),

        // Contact actions
        if ((employee.email != null && employee.email!.isNotEmpty) ||
            (employee.phoneNumber != null && employee.phoneNumber!.isNotEmpty))
          ControlSection.children(
            title: context.l10n.activities_contacts,
            sectionPadding: EdgeInsets.zero,
            titleItemsSpacing: LayoutConstants.kPageVerticalPadding,
            children: [
              if (employee.email != null && employee.email!.isNotEmpty)
                StandardSelector(
                  label: context.l10n.activities_email,
                  value: employee.email!,
                  icon: PhosphorIcons.envelope(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () => _launchEmail(employee.email),
                ),
              if (employee.phoneNumber != null &&
                  employee.phoneNumber!.isNotEmpty)
                StandardSelector(
                  label: context.l10n.activities_phone,
                  value: employee.phoneNumber!,
                  icon: PhosphorIcons.phone(PhosphorIconsStyle.light),
                  color: cs.secondary,
                  isSelected: false,
                  onTap: () => _launchPhone(employee.phoneNumber),
                ),
            ],
          ),

        // Work Info
        if ((employee.companyName != null &&
                employee.companyName!.isNotEmpty) ||
            (employee.workLocation != null &&
                employee.workLocation!.isNotEmpty))
          ControlSection.children(
            title: context.l10n.activities_company,
            sectionPadding: EdgeInsets.zero,
            titleItemsSpacing: LayoutConstants.kPageVerticalPadding,
            children: [
              if (employee.companyName != null &&
                  employee.companyName!.isNotEmpty)
                StandardSelector(
                  label: context.l10n
                      .activities_client, // Reusing 'Azienda' label usually
                  value: employee.companyName!,
                  icon: PhosphorIcons.buildings(PhosphorIconsStyle.light),

                  isSelected: false,
                  onTap: () {},
                ),
              if (employee.workLocation != null &&
                  employee.workLocation!.isNotEmpty)
                StandardSelector(
                  label: context.l10n.activities_workLocation,
                  value: employee.workLocation!,
                  icon: PhosphorIcons.mapPin(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
            ],
          ),

        // Employment Info
        if ((employee.hiringDate != null && employee.hiringDate!.isNotEmpty) ||
            (employee.contractExpiry != null &&
                employee.contractExpiry!.isNotEmpty))
          ControlSection.children(
            title: context.l10n.activities_contract,
            sectionPadding: EdgeInsets.zero,
            titleItemsSpacing: LayoutConstants.kPageVerticalPadding,
            children: [
              if (employee.hiringDate != null &&
                  employee.hiringDate!.isNotEmpty)
                StandardSelector(
                  label: context.l10n.activities_hiringDate,
                  value: employee.hiringDate!,
                  icon: PhosphorIcons.briefcase(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
              if (employee.contractExpiry != null &&
                  employee.contractExpiry!.isNotEmpty)
                StandardSelector(
                  label: context
                      .l10n.activities_contractExpiry, // 'Scadenza Contratto'
                  value: employee.contractExpiry!,
                  icon: PhosphorIcons.calendarX(PhosphorIconsStyle.light),

                  isSelected: false,
                  onTap: () {},
                ),
            ],
          ),

        // Education & Bio
        if ((employee.education != null && employee.education!.isNotEmpty) ||
            (employee.specialization != null &&
                employee.specialization!.isNotEmpty) ||
            (employee.birthDate != null && employee.birthDate!.isNotEmpty))
          ControlSection.children(
            title: context.l10n.activities_personalInfo, // 'Info Personali'
            sectionPadding: EdgeInsets.zero,
            titleItemsSpacing: LayoutConstants.kPageVerticalPadding,
            children: [
              if (employee.education != null && employee.education!.isNotEmpty)
                StandardSelector(
                  label: context.l10n.activities_education,
                  value: employee.education!,
                  icon: PhosphorIcons.graduationCap(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
              if (employee.specialization != null &&
                  employee.specialization!.isNotEmpty)
                StandardSelector(
                  label: context
                      .l10n.activities_specialization, // 'Specializzazione'
                  value: employee.specialization!,
                  icon: PhosphorIcons.certificate(PhosphorIconsStyle.light),

                  isSelected: false,
                  onTap: () {},
                ),
              if (employee.birthDate != null && employee.birthDate!.isNotEmpty)
                StandardSelector(
                  label: context.l10n.activities_birthDate,
                  value: employee.birthDate!,
                  icon: PhosphorIcons.cake(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
              if (employee.birthPlace != null &&
                  employee.birthPlace!.isNotEmpty)
                StandardSelector(
                  label: context.l10n.activities_birthPlace,
                  value: employee.birthPlace!,
                  icon: PhosphorIcons.mapPin(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
            ],
          ),
      ],
    );
  }

  Widget _buildHeader(BuildContext context, ColorScheme cs) {
    final theme = Theme.of(context);

    return Column(
      children: [
        // Avatar
        CircleAvatar(
          radius: 32,
          backgroundColor: cs.primaryContainer,
          backgroundImage:
              employee.avatarUrl != null && employee.avatarUrl!.isNotEmpty
                  ? NetworkImage(employee.avatarUrl!)
                  : null,
          child: employee.avatarUrl == null || employee.avatarUrl!.isEmpty
              ? Text(
                  employee.initials,
                  style: theme.textTheme.titleLarge?.copyWith(
                    color: cs.onPrimaryContainer,
                    fontWeight: FontWeight.w600,
                  ),
                )
              : null,
        ),
        const SizedBox(height: 12),
        // Name and role
        Text(
          employee.fullName.capitalize(),
          style: theme.textTheme.titleMedium?.copyWith(
            fontWeight: FontWeight.w600,
          ),
        ),
        if (role != null)
          Text(
            role!,
            style: theme.textTheme.bodyMedium?.copyWith(
              color: cs.onSurfaceVariant,
            ),
          ),
      ],
    );
  }
}

