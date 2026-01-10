// features/profile/pages/customizations_menu_page.dart
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/widgets/scaffolds/smart_menu_scaffold.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class CustomizationsMenuPage extends StatelessWidget {
  const CustomizationsMenuPage({super.key});

  @override
  Widget build(BuildContext context) {
    return SmartMenuScaffold(
      title: context.l10n.profile_customizations_title,
      groups: [
        [
          MenuAction(
            icon: PhosphorIcons.palette(PhosphorIconsStyle.light),
            label: context.l10n.profile_customizations_theme,
            subtitle: context.l10n.profile_customizations_theme_sub,
            color: FeatureColors.getColorFor('indigo', 1),
            route: Routes.profileCustomizationsTheme,
          ),
          MenuAction(
            icon: PhosphorIcons.dotsThreeCircle(PhosphorIconsStyle.light),
            label: context.l10n.profile_customizations_navbar,
            subtitle: context.l10n.profile_customizations_navbar_sub,
            color: FeatureColors.getColorFor('teal', 1),
            route: Routes.profileCustomizationsNavbar,
          ),
          MenuAction(
            icon: PhosphorIcons.globe(PhosphorIconsStyle.light),
            label: context.l10n.profile_customizations_language,
            subtitle: context.l10n.profile_customizations_language,
            color: FeatureColors.getColorFor('cyan', 1),
            route: Routes.profileCustomizationsLanguage,
          ),
          MenuAction(
            icon: PhosphorIcons.handTap(PhosphorIconsStyle.light),
            label: context.l10n.profile_customizations_buttons,
            subtitle: context.l10n.profile_customizations_buttons_sub,
            color: FeatureColors.getColorFor('orange', 1),
            route: Routes.profileCustomizationsButtons,
          ),
        ],
      ],
    );
  }
}

