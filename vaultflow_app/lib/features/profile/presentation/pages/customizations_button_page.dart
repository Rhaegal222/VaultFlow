// features/settings/pages/customizations_button_page.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class CustomizationsButtonPage extends StatelessWidget {
  const CustomizationsButtonPage({super.key});

  @override
  Widget build(BuildContext context) {
    return TiledPageScaffold(
      title: context.l10n.profile_buttons_title,
      showBackButton: true,
      groups: [
        [
          NavigationControl(
            icon: PhosphorIcons.stamp(PhosphorIconsStyle.light),
            label: context.l10n.profile_buttons_stamp,
            subtitle: context.l10n.profile_buttons_stamp_sub,
            color: FeatureColors.getColorFor('amber', 2),
            onTap: () => NavigationService.I
                .goSafe(Routes.profileCustomizationsButtonsStampButton),
          ),
        ],
      ],
    );
  }
}

