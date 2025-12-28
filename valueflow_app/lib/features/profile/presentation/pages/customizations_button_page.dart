// features/settings/pages/customizations_button_page.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow/common/widgets/controls/controls.dart';
import 'package:vaultflow/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow/app/pages/app_page.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';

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
            onTap: () {
              // TODO: Implement stamp button customization feature
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(content: Text(context.l10n.dashboard_comingSoon)),
              );
            },
          ),
        ],
      ],
    );
  }
}
