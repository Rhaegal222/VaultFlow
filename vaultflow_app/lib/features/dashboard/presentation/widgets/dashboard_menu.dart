import 'dart:io';
import 'package:flutter/material.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/config/app_config.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/extensions/widget_policy_extension.dart';
import 'package:vaultflow_app/common/widgets/containers/offcanvas.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/navigation_control.dart';
import 'package:vaultflow_app/app/constants/app_permissions.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/features/version_control/presentation/cubit/version_control_cubit.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:url_launcher/url_launcher.dart';

/// Shows the dashboard menu offcanvas with update option and QR login.
void showDashboardMenu(BuildContext context) {
  ControlOffcanvas.show(
    context: context,
    isFullWidth: true,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Update Available tile
        if (GetIt.I<VersionControlCubit>().updateAvailable)
          NavigationControl(
            label: context.l10n.dashboard_menuUpdateApp,
            subtitle: context.l10n.dashboard_menuUpdateAppSub,
            icon: PhosphorIcons.arrowsClockwise(PhosphorIconsStyle.light),
            color: Colors.red,
            onTap: () async {
              Navigator.of(context, rootNavigator: true).pop();
              final storeUrl = GetIt.I<VersionControlCubit>().storeUrl;
              if (storeUrl != null && storeUrl.isNotEmpty) {
                String finalUrl = storeUrl;
                if (Platform.isIOS && finalUrl.contains('apps.apple.com')) {
                  finalUrl = finalUrl.replaceFirst('https://', 'itms-apps://');
                }

                final uri = Uri.parse(finalUrl);
                try {
                  if (await canLaunchUrl(uri)) {
                    await launchUrl(uri, mode: LaunchMode.externalApplication);
                  } else if (finalUrl != storeUrl) {
                    final fallbackUri = Uri.parse(storeUrl);
                    if (await canLaunchUrl(fallbackUri)) {
                      await launchUrl(fallbackUri,
                          mode: LaunchMode.externalApplication);
                    }
                  }
                } catch (e) {
                  debugPrint('Error launching store URL: $e');
                }
              }
            },
          ),
        NavigationControl(
          label: context.l10n.dashboard_menuDesktopAccess,
          subtitle: context.l10n.dashboard_menuDesktopAccessSub,
          icon: PhosphorIcons.qrCode(PhosphorIconsStyle.light),
          onTap: () {
            GetIt.I<LogMessageUseCase>().info('QR Code scanner tapped 📷');
            Navigator.of(context, rootNavigator: true).pop();
            context.push(Routes.dashboardDesktopAuthorizationQr);
          },
        ).withPermission(AppPermissions.debug.read),
        const Spacer(),
        Padding(
          padding: const EdgeInsets.all(16.0),
          child: Builder(builder: (context) {
            return Text(
              'v${AppConfig.appVersion} (${AppConfig.buildNumber})',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: Theme.of(context).colorScheme.outline,
                  ),
            );
          }),
        ),
      ],
    ),
  );
}

