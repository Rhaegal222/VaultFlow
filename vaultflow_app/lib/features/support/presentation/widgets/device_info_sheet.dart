import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// DeviceInfoSheet - Detail view for device information
///
/// Displays key-value pairs of device info passed from IssueDetailsSheet.
class DeviceInfoSheet extends StatelessWidget {
  final Map<String, dynamic> deviceInfo;
  final VoidCallback onBack;

  const DeviceInfoSheet({
    super.key,
    required this.deviceInfo,
    required this.onBack,
  });

  /// Show the sheet as a replacement (drill-down)
  static Future<void> show(
    BuildContext context, {
    required Map<String, dynamic> deviceInfo,
    required VoidCallback onBack,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (ctx) => DeviceInfoSheet(
        deviceInfo: deviceInfo,
        onBack: onBack,
      ),
    );
  }

  ({String label, IconData icon}) _getDeviceInfoConfig(
    BuildContext context,
    String key,
  ) {
    return switch (key) {
      'app_version' => (
          label: context.l10n.support_deviceAppVersion,
          icon: PhosphorIcons.appWindow(PhosphorIconsStyle.light),
        ),
      'build_number' => (
          label: context.l10n.support_deviceBuildNumber,
          icon: PhosphorIcons.gitCommit(PhosphorIconsStyle.light),
        ),
      'platform' => (
          label: context.l10n.support_devicePlatform,
          icon: PhosphorIcons.desktop(PhosphorIconsStyle.light),
        ),
      'version' => (
          label: context.l10n.support_deviceVersion,
          icon: PhosphorIcons.hash(PhosphorIconsStyle.light),
        ),
      'sdk' => (
          label: context.l10n.support_deviceSdk,
          icon: PhosphorIcons.code(PhosphorIconsStyle.light),
        ),
      'manufacturer' => (
          label: context.l10n.support_deviceManufacturer,
          icon: PhosphorIcons.factory(PhosphorIconsStyle.light),
        ),
      'model' => (
          label: context.l10n.support_deviceModel,
          icon: PhosphorIcons.deviceMobile(PhosphorIconsStyle.light),
        ),
      _ => (
          label: key,
          icon: PhosphorIcons.cpu(PhosphorIconsStyle.light),
        ),
    };
  }

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: context.l10n.support_detailDeviceInfo,
      onBack: onBack,
      children: [
        // 1. App Version & Build Number
        if (deviceInfo.keys
            .any((k) => ['app_version', 'build_number'].contains(k)))
          ControlRow(
            children: [
              for (final key in ['app_version', 'build_number'])
                if (deviceInfo.containsKey(key))
                  BorderedBox(
                    label: _getDeviceInfoConfig(context, key).label,
                    labelIcon: _getDeviceInfoConfig(context, key).icon,
                    child: Text(
                      '${deviceInfo[key]}',
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.w600,
                            fontSize: 14,
                          ),
                    ),
                  ),
            ],
          ),

        // 2. Platform, Version, SDK
        if (deviceInfo.keys
            .any((k) => ['platform', 'version', 'sdk'].contains(k)))
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              for (final key in ['platform', 'version', 'sdk'])
                if (deviceInfo.containsKey(key)) ...[
                  if (key != 'platform') const SizedBox(width: 8),
                  Expanded(
                    flex: key == 'platform' ? 2 : 1,
                    child: BorderedBox(
                      label: _getDeviceInfoConfig(context, key).label,
                      labelIcon: key == 'platform'
                          ? _getDeviceInfoConfig(context, key).icon
                          : null,
                      child: Text(
                        '${deviceInfo[key]}',
                        style:
                            Theme.of(context).textTheme.titleMedium?.copyWith(
                                  fontWeight: FontWeight.w600,
                                  fontSize: 14,
                                ),
                      ),
                    ),
                  ),
                ],
            ],
          ),

        // 3. Other items
        ...deviceInfo.entries
            .where((e) => ![
                  'platform',
                  'version',
                  'sdk',
                  'app_version',
                  'build_number'
                ].contains(e.key))
            .map((e) {
          final config = _getDeviceInfoConfig(context, e.key);
          return BorderedBox(
            label: config.label,
            labelIcon: config.icon,
            contentPadding: EdgeInsets.zero,
            child: Text(
              '${e.value}',
              style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w600,
                    fontSize: 14,
                  ),
            ),
          );
        }),
      ],
    );
  }
}

