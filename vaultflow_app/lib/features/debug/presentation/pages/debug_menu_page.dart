import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/widgets/scaffolds/smart_menu_scaffold.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class DebugMenuPage extends StatelessWidget {
  const DebugMenuPage({super.key});

  @override
  Widget build(BuildContext context) {
    return SmartMenuScaffold(
      title: null,
      groups: [
        [
          MenuAction(
            icon: PhosphorIcons.mapPin(PhosphorIconsStyle.light),
            label: context.l10n.debug_menu_locationStatus,
            subtitle: context.l10n.debug_menu_locationSubtitle,
            color: FeatureColors.getColorFor('blue', 2),
            route: Routes.debugDebugLocation,
          ),
          MenuAction(
            icon: PhosphorIcons.terminal(PhosphorIconsStyle.light),
            label: context.l10n.debug_menu_logViewer,
            subtitle: context.l10n.debug_menu_logViewerSubtitle,
            color: FeatureColors.getColorFor('purple', 2),
            route: Routes.debugDebugLogs,
          ),
          MenuAction(
            icon: PhosphorIcons.hardDrives(PhosphorIconsStyle.light),
            label: context.l10n.debug_menu_workerStatus,
            subtitle: context.l10n.debug_menu_workerSubtitle,
            color: FeatureColors.getColorFor('orange', 2),
            route: Routes.debugDebugWorker,
          ),
          MenuAction(
            icon: PhosphorIcons.bell(PhosphorIconsStyle.light),
            label: context.l10n.debug_menu_notifications,
            subtitle: context.l10n.debug_menu_notificationsSubtitle,
            color: FeatureColors.getColorFor('yellow', 2),
            route: Routes.debugDebugNotifications,
          ),
        ],
        [
          MenuAction(
            icon: PhosphorIcons.link(PhosphorIconsStyle.light),
            label: context.l10n.debug_menu_systemBridge,
            subtitle: context.l10n.debug_menu_systemBridgeSubtitle,
            color: FeatureColors.getColorFor('cyan', 3),
            route: Routes.debugDebugSystem,
          ),
          MenuAction(
            icon: PhosphorIcons.database(PhosphorIconsStyle.light),
            label: context.l10n.debug_menu_databaseStatus,
            subtitle: context.l10n.debug_menu_databaseSubtitle,
            color: FeatureColors.getColorFor('blue', 2),
            route: Routes.debugDebugDatabase,
          ),
          MenuAction(
            icon: PhosphorIcons.clockUser(PhosphorIconsStyle.light),
            label: context.l10n.debug_menu_timeTravel,
            subtitle: context.l10n.debug_menu_timeTravelSubtitle,
            color: FeatureColors.getColorFor('teal', 2),
            route: Routes.debugDebugTimeTravel,
          ),
          MenuAction(
            icon: PhosphorIcons.squaresFour(PhosphorIconsStyle.light),
            label: context.l10n.debug_menu_uiCatalog,
            subtitle: context.l10n.debug_menu_uiCatalogSubtitle,
            color: FeatureColors.getColorFor('green', 2),
            route: Routes.debugDebugUi,
          ),
        ],
      ],
    );
  }
}

