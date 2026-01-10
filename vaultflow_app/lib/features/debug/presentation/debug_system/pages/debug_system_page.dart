import 'dart:io';

import 'package:flutter/material.dart';
import 'package:get_it/get_it.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';

import 'package:vaultflow_app/core/infrastructure/domain/services/system_settings_service.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class DebugSystemPage extends StatelessWidget {
  const DebugSystemPage({super.key});

  @override
  Widget build(BuildContext context) {
    final settings = GetIt.I<SystemSettingsService>();

    return TiledPageScaffold(
      title: context.l10n.debug_system_title,
      showBackButton: true,
      groups: [
        [
          NavigationControl(
            label: context.l10n.debug_system_settings_app,
            subtitle: Platform.isIOS
                ? context.l10n.debug_system_settings_appSubtitle
                : context.l10n.debug_system_settings_appSubtitleSystem,
            icon: PhosphorIcons.gearSix(PhosphorIconsStyle.light),
            color: FeatureColors.colorForKey('system.settings', group: 'blue'),
            onTap: () => settings.openAppSettings(),
          ),
          if (Platform.isAndroid) ...[
            NavigationControl(
              label: context.l10n.debug_system_settings_location,
              subtitle: context.l10n.debug_system_settings_locationSubtitle,
              icon: PhosphorIcons.mapPin(PhosphorIconsStyle.light),
              color:
                  FeatureColors.colorForKey('system.location', group: 'green'),
              onTap: () => settings.openLocationSettings(),
            ),
            NavigationControl(
              label: context.l10n.debug_system_settings_network,
              subtitle: context.l10n.debug_system_settings_networkSubtitle,
              icon: PhosphorIcons.wifiHigh(PhosphorIconsStyle.light),
              color:
                  FeatureColors.colorForKey('system.network', group: 'orange'),
              onTap: () => settings.openNetworkSettings(),
            ),
            NavigationControl(
              label: context.l10n.debug_system_settings_datetime,
              subtitle: context.l10n.debug_system_settings_datetimeSubtitle,
              icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
              color:
                  FeatureColors.colorForKey('system.datetime', group: 'purple'),
              onTap: () => settings.openDateTimeSettings(),
            ),
          ]
        ]
      ],
    );
  }
}

