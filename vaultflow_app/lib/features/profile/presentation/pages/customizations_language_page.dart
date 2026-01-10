import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/base_tile_control.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/core/localization/locale_cubit.dart';
import 'package:vaultflow_app/core/localization/locale_state.dart';

class CustomizationsLanguagePage extends StatelessWidget {
  const CustomizationsLanguagePage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<LocaleCubit, LocaleState>(
      builder: (context, state) {
        final currentLocale =
            state is LocaleLoaded ? state.locale : const Locale('it');

        return TiledPageScaffold(
          title: context.l10n.profile_customizations_language,
          groups: [
            [
              BaseTileControl(
                icon: PhosphorIcons.globe(PhosphorIconsStyle.light),
                label: context.l10n.profile_language_en,
                color: FeatureColors.getColorFor('cyan', 1),
                isSelected: currentLocale.languageCode == 'en',
                trailing: currentLocale.languageCode == 'en'
                    ? Icon(
                        PhosphorIcons.check(PhosphorIconsStyle.bold),
                        color: FeatureColors.getColorFor('cyan', 1),
                        size: 22,
                      )
                    : null,
                onTap: () =>
                    context.read<LocaleCubit>().setLocale(const Locale('en')),
              ),
              BaseTileControl(
                icon: PhosphorIcons.globe(PhosphorIconsStyle.light),
                label: context.l10n.profile_language_it,
                color: FeatureColors.getColorFor('red', 1),
                isSelected: currentLocale.languageCode == 'it',
                trailing: currentLocale.languageCode == 'it'
                    ? Icon(
                        PhosphorIcons.check(PhosphorIconsStyle.bold),
                        color: FeatureColors.getColorFor('red', 1),
                        size: 22,
                      )
                    : null,
                onTap: () =>
                    context.read<LocaleCubit>().setLocale(const Locale('it')),
              ),
            ],
          ],
        );
      },
    );
  }
}

