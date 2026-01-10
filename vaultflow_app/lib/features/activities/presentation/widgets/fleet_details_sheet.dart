import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_vehicle.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/vehicle_details_sheet.dart';

/// Detail sheet for viewing the fleet (list of vehicles)
/// Opens as a sub-sheet from the activity details
/// Supports back navigation to parent sheet
class FleetDetailsSheet extends StatelessWidget {
  final List<ActivityVehicle> vehicles;
  final String? title;
  final VoidCallback? onBack;

  const FleetDetailsSheet({
    super.key,
    required this.vehicles,
    this.title,
    this.onBack,
  });

  /// Show this sheet with back navigation support
  static Future<void> show(
    BuildContext context, {
    required List<ActivityVehicle> vehicles,
    String? title,
    VoidCallback? onBack,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (context) => FleetDetailsSheet(
        vehicles: vehicles,
        title: title,
        onBack: onBack,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: title ?? context.l10n.activities_vehicles,
      onBack: onBack,
      children: vehicles.map((v) {
        final numero = v.vehicle?.vehicleNumber;
        final targa = v.vehicle?.plate;
        final displayValue = numero != null && targa != null
            ? '#$numero - $targa'
            : targa ?? v.vehicle?.description ?? '';
        return StandardSelector(
          label: context.l10n.activities_vehicle,
          value: displayValue.toUpperCase(),
          subtitle: v.vehicle?.description,
          icon: PhosphorIcons.car(PhosphorIconsStyle.light),
          isSelected: false,
          trailing: Icon(
            PhosphorIcons.caretRight(PhosphorIconsStyle.light),
            size: 18,
            color: Theme.of(context).colorScheme.onSurfaceVariant,
          ),
          onTap: () {
            final capturedVehicle = v;
            final capturedVehicles = vehicles;
            final capturedTitle = title;
            final capturedParentOnBack = onBack;

            SheetScaffold.replaceSheet(
              context: context,
              showNext: (safeContext) {
                VehicleDetailsSheet.show(
                  safeContext,
                  vehicle: capturedVehicle,
                  onBack: () => FleetDetailsSheet.show(
                    safeContext,
                    vehicles: capturedVehicles,
                    title: capturedTitle,
                    onBack: capturedParentOnBack,
                  ),
                );
              },
            );
          },
        );
      }).toList(),
    );
  }
}

