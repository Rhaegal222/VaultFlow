import 'package:flutter/material.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';

import 'package:vaultflow_app/common/widgets/scaffolds/smart_menu_scaffold.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/app/constants/app_permissions.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/domain/entities/policy.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// Menu page for Support feature (developers only)
/// Shows options to report an issue or view existing issues
class SupportMenuPage extends StatelessWidget {
  const SupportMenuPage({super.key});

  @override
  Widget build(BuildContext context) {
    return SmartMenuScaffold(
      title: context.l10n.support_menuTitle,
      groups: [
        [
          MenuAction(
            label: context.l10n.support_menuMyIssues,
            subtitle: context.l10n.support_menuMyIssuesSub,
            icon: PhosphorIcons.listBullets(PhosphorIconsStyle.light),
            color: FeatureColors.getColorFor('orange', 1),
            route: Routes.profileSupportSupportIssues,
          ),
          MenuAction(
            label: context.l10n.support_menuManageIssues,
            subtitle: context.l10n.support_menuManageIssuesSub,
            icon: PhosphorIcons.listChecks(PhosphorIconsStyle.light),
            color: FeatureColors.getColorFor('blue', 1),
            route: Routes.profileSupportSupportManageIssues,
            policy: PermissionPolicy(AppPermissions.debug.read),
          ),
        ],
      ],
    );
  }
}

