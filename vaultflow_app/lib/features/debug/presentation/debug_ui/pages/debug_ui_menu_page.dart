// lib/pages/debug_ui_menu_page.dart
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/widgets/scaffolds/smart_menu_scaffold.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class DebugUiMenuPage extends StatelessWidget {
  const DebugUiMenuPage({super.key});

  @override
  Widget build(BuildContext context) {
    return SmartMenuScaffold(
      title: context.l10n.debug_menu_title,
      groups: [
        [
          MenuAction(
            label: context.l10n.debug_menu_inputsLabel,
            subtitle: context.l10n.debug_menu_inputsSubtitle,
            icon: PhosphorIcons.textT(PhosphorIconsStyle.light),
            color: FeatureColors.colorForKey('ui.menu.inputs', group: 'teal'),
            route: Routes.debugDebugUiDebugUiInputs,
          ),
          MenuAction(
            label: context.l10n.debug_menu_selectionLabel,
            subtitle: context.l10n.debug_menu_selectionSubtitle,
            icon: PhosphorIcons.toggleRight(PhosphorIconsStyle.light),
            color:
                FeatureColors.colorForKey('ui.menu.selection', group: 'purple'),
            route: Routes.debugDebugUiDebugUiSelection,
          ),
          MenuAction(
            label: context.l10n.debug_menu_datetimeLabel,
            subtitle: context.l10n.debug_menu_datetimeSubtitle,
            icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
            color:
                FeatureColors.colorForKey('ui.menu.datetime', group: 'green'),
            route: Routes.debugDebugUiDebugUiDatetime,
          ),
          MenuAction(
            label: context.l10n.debug_menu_loadersLabel,
            subtitle: context.l10n.debug_menu_loadersSubtitle,
            icon: PhosphorIcons.spinner(PhosphorIconsStyle.light),
            color: FeatureColors.colorForKey('ui.menu.loaders', group: 'blue'),
            route: Routes.debugDebugUiDebugUiLoaders,
          ),
          MenuAction(
            label: context.l10n.debug_menu_layoutLabel,
            subtitle: context.l10n.debug_menu_layoutSubtitle,
            icon: PhosphorIcons.layout(PhosphorIconsStyle.light),
            color: FeatureColors.colorForKey('ui.menu.layout_actions',
                group: 'red'),
            route: Routes.debugDebugUiDebugUiLayoutActions,
          ),
          MenuAction(
            label: context.l10n.debug_menu_displayLabel,
            subtitle: context.l10n.debug_menu_displaySubtitle,
            icon: PhosphorIcons.stack(PhosphorIconsStyle.light),
            color: FeatureColors.colorForKey('ui.menu.display_components',
                group: 'cyan'),
            route: Routes.debugDebugUiDebugUiDisplay,
          ),
        ],
      ],
    );
  }
}

