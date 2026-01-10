import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/control_sheet.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/permission_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class PermissionTypeSheet {
  const PermissionTypeSheet._();

  static Future<void> show({
    required BuildContext context,
    required PermissionType? selectedType,
    required ValueChanged<PermissionType> onTypeSelected,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetContext) => _TypeSheetContent(
        selectedType: selectedType,
        onTypeSelected: (type) {
          onTypeSelected(type);
          Navigator.pop(sheetContext);
        },
      ),
    );
  }

  // Helpers exposed for public usage
  static String labelOf(PermissionType t) => switch (t) {
        PermissionType.vacation => 'Ferie',
        PermissionType.illness => 'Malattia',
        PermissionType.hourlyLeave => 'Permesso',
        PermissionType.other => 'Altro',
        _ => 'Altro',
      };

  static IconData iconOf(PermissionType t) => switch (t) {
        PermissionType.vacation =>
          PhosphorIcons.calendar(PhosphorIconsStyle.light),
        PermissionType.illness =>
          PhosphorIcons.maskSad(PhosphorIconsStyle.light),
        PermissionType.hourlyLeave =>
          PhosphorIcons.clock(PhosphorIconsStyle.light),
        PermissionType.other =>
          PhosphorIcons.plusCircle(PhosphorIconsStyle.light),
        _ => PhosphorIcons.question(PhosphorIconsStyle.light),
      };

  static Color colorOf(PermissionType t) {
    return PermissionProperties.getColorForType(t);
  }
}

class _TypeSheetContent extends StatelessWidget {
  final PermissionType? selectedType;
  final ValueChanged<PermissionType> onTypeSelected;

  const _TypeSheetContent({
    required this.selectedType,
    required this.onTypeSelected,
  });

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: context.l10n.permissions_typeSheetTitle,
      actionLabel: context.l10n.common_back,
      actionIcon: PhosphorIcons.arrowLeft(PhosphorIconsStyle.light),
      onAction: () => Navigator.pop(context),
      children: [
        _buildOption(
          context,
          PermissionType.vacation,
          context.l10n.permissions_typeVacation,
        ),
        _buildOption(
          context,
          PermissionType.illness,
          context.l10n.permissions_typeIllness,
        ),
        _buildOption(
          context,
          PermissionType.hourlyLeave,
          context.l10n.permissions_typePermesso,
        ),
        _buildOption(
          context,
          PermissionType.other,
          context.l10n.permissions_typeOther,
        ),
      ],
    );
  }

  Widget _buildOption(
    BuildContext context,
    PermissionType type,
    String label,
  ) {
    return StandardSelector(
      label: label,
      icon: PermissionTypeSheet.iconOf(type),
      color: PermissionTypeSheet.colorOf(type),
      isSelected: selectedType == type,
      onTap: () => onTypeSelected(type),
    );
  }
}

