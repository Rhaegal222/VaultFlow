import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_vehicle.dart';

/// Detail sheet for viewing a single vehicle
/// Opens as a sub-sheet from the fleet sheet
/// Supports back navigation to parent sheet
class VehicleDetailsSheet extends StatelessWidget {
  final ActivityVehicle vehicle;
  final VoidCallback? onBack;

  const VehicleDetailsSheet({
    super.key,
    required this.vehicle,
    this.onBack,
  });

  /// Show this sheet with back navigation support
  static Future<void> show(
    BuildContext context, {
    required ActivityVehicle vehicle,
    VoidCallback? onBack,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (context) => VehicleDetailsSheet(
        vehicle: vehicle,
        onBack: onBack,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final cs = Theme.of(context).colorScheme;

    return SheetScaffold(
      title: context.l10n.activities_vehicle,
      onBack: onBack,
      children: [
        _buildHeader(context, cs),

        // Vehicle Info Section
        ControlSection.children(
          title: context.l10n.activities_details,
          sectionPadding: EdgeInsets.zero,
          titleItemsSpacing: LayoutConstants.kPageVerticalPadding,
          children: [
            if (vehicle.vehicle?.vehicleNumber != null)
              StandardSelector(
                label: context.l10n.activities_vehicleNumber,
                value: '#${vehicle.vehicle!.vehicleNumber}',
                icon: PhosphorIcons.hashStraight(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              ),
            if (vehicle.vehicle?.plate != null &&
                vehicle.vehicle!.plate!.isNotEmpty)
              StandardSelector(
                label: context.l10n.activities_plate,
                value: vehicle.vehicle!.plate!,
                icon:
                    PhosphorIcons.identificationCard(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              ),
            if (vehicle.vehicle?.description != null &&
                vehicle.vehicle!.description!.isNotEmpty)
              StandardSelector(
                label: context.l10n.activities_model,
                value: vehicle.vehicle!.description!,
                icon: PhosphorIcons.car(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              ),
          ],
        ),
      ],
    );
  }

  Widget _buildHeader(BuildContext context, ColorScheme cs) {
    return Container(
      decoration: BoxDecoration(
        color: cs.primaryContainer,
        shape: BoxShape.circle,
      ),
      width: 80,
      height: 80,
      child: Icon(
        PhosphorIcons.car(PhosphorIconsStyle.fill),
        size: 40,
        color: cs.onPrimaryContainer,
      ),
    );
  }
}

