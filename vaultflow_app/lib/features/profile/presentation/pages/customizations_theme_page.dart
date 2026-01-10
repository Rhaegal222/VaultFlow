// features/settings/pages/customizations_theme_page.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/widgets/decorator_panel_widget.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/widgets/decorator_selector_widget.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/features/profile/presentation/widgets/font_picker.dart';
import 'package:vaultflow_app/features/profile/presentation/widgets/theme_picker.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class CustomizationsThemePage extends StatefulWidget {
  const CustomizationsThemePage({super.key});

  @override
  State<CustomizationsThemePage> createState() =>
      _CustomizationsThemePageState();
}

class _CustomizationsThemePageState extends State<CustomizationsThemePage> {
  bool _isThemeExpanded = false;
  bool _isFontExpanded = false;
  bool _isEffectsExpanded = false;
  bool _isEffectsCustomizationExpanded = false;

  @override
  Widget build(BuildContext context) {
    return PageScaffold(
      title: context.l10n.profile_theme_title,
      showBackButton: true,
      body: TiledPageBody(
        groups: [
          [
            CustomControl(
              icon: PhosphorIcons.palette(PhosphorIconsStyle.light),
              label: context.l10n.profile_theme_colors,
              subtitle: context.l10n.profile_theme_colors_sub,
              color: FeatureColors.getColorFor(
                  'red', 2), // 600 (accento principale)
              isExpanded: _isThemeExpanded,
              onTap: () => setState(() => _isThemeExpanded = !_isThemeExpanded),
              child: const ThemePicker(),
            ),
            CustomControl(
              icon: PhosphorIcons.magicWand(PhosphorIconsStyle.light),
              label: context.l10n.profile_theme_effects,
              subtitle: context.l10n.profile_theme_effects_sub,
              color: FeatureColors.getColorFor('indigo', 1), // 1000
              isExpanded: _isEffectsExpanded,
              onTap: () =>
                  setState(() => _isEffectsExpanded = !_isEffectsExpanded),
              child: const DecoratorSelectorWidget(),
            ),
            CustomControl(
              icon: PhosphorIcons.faders(PhosphorIconsStyle.light),
              label: context.l10n.profile_theme_customization,
              subtitle: context.l10n.profile_theme_customization_sub,
              color: FeatureColors.getColorFor('green', 2), // 600
              isExpanded: _isEffectsCustomizationExpanded,
              onTap: () => setState(
                () => _isEffectsCustomizationExpanded =
                    !_isEffectsCustomizationExpanded,
              ),
              child: const DecoratorPanelWidget(),
            ),
            CustomControl(
              icon: PhosphorIcons.textAa(PhosphorIconsStyle.light),
              label: context.l10n.profile_theme_font,
              subtitle: context.l10n.profile_theme_font_sub,
              color: FeatureColors.getColorFor('purple', 2),
              isExpanded: _isFontExpanded,
              onTap: () => setState(() => _isFontExpanded = !_isFontExpanded),
              child: const FontPicker(),
            ),
          ],
        ],
      ),
    );
  }
}

