import 'package:flutter/material.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow/app/app_config.dart';
import 'package:vaultflow/app/routing/generated/routing_tree.g.dart';
import 'package:vaultflow/common/extensions/widget_policy_extension.dart';
import 'package:vaultflow/common/widgets/containers/offcanvas.dart';
import 'package:vaultflow/common/widgets/controls/actions/navigation_control.dart';
import 'package:vaultflow/core/constants/app_permissions.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';
import 'package:vaultflow/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow/core/logging/domain/extensions/logger_extensions.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// Shows the dashboard menu offcanvas with update option and QR login.
void showDashboardMenu(BuildContext context) {
  ControlOffcanvas.show(
    context: context,
    isFullWidth: true,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Update Available tile - disabled until VersionControl feature is implemented
        // TODO: Re-enable when VersionControlCubit is implemented
        // if (GetIt.I<VersionControlCubit>().updateAvailable) ...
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
