// features/profile/pages/customizations_stamp_button_page.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';

import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/features/timestamp/presentation/notifiers/button_style_notifier.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/settings/button_interaction_picker.dart';
import 'package:provider/provider.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:get_it/get_it.dart';

class CustomizationsStampButtonPage extends StatefulWidget {
  const CustomizationsStampButtonPage({super.key});

  @override
  State<CustomizationsStampButtonPage> createState() =>
      _CustomizationsStampButtonPageState();
}

class _CustomizationsStampButtonPageState
    extends State<CustomizationsStampButtonPage> {
  bool _isInteractionExpanded = true;

  @override
  Widget build(BuildContext context) {
    return ChangeNotifierProvider<ButtonStyleNotifier>(
      create: (_) => GetIt.I<ButtonStyleNotifier>(),
      child: TiledPageScaffold(
        title: context.l10n.profile_stamp_button_title,
        showBackButton: true,
        groups: [
          [
            CustomControl(
              icon: PhosphorIcons.handTap(PhosphorIconsStyle.light),
              label: context.l10n.profile_stamp_interaction,
              subtitle: context.l10n.profile_stamp_interaction_sub,
              color: FeatureColors.getColorFor('orange', 2),
              isExpanded: _isInteractionExpanded,
              onTap: () => setState(
                  () => _isInteractionExpanded = !_isInteractionExpanded),
              child: const ButtonInteractionPicker(),
            ),
          ],
        ],
      ),
    );
  }
}

