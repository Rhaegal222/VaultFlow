// lib/app/app_theme_builder.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/theme.dart';
import 'package:vaultflow_app/core/fonts/font_config.dart';
import 'package:vaultflow_app/core/fonts/font_cubit.dart';
import 'package:vaultflow_app/core/fonts/font_state.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/settings_cubit.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/settings_state.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart'
    as domain;
import 'package:flutter_bloc/flutter_bloc.dart';

class AppThemeBuilder extends StatelessWidget {
  final Widget Function(
    ThemeData lightTheme,
    ThemeData darkTheme,
    ThemeMode mode,
  ) builder;

  const AppThemeBuilder({
    super.key,
    required this.builder,
  });

  ThemeMode _mapThemeMode(domain.ThemeMode mode) {
    switch (mode) {
      case domain.ThemeMode.light:
        return ThemeMode.light;
      case domain.ThemeMode.dark:
        return ThemeMode.dark;
      case domain.ThemeMode.system:
        return ThemeMode.system;
    }
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<SettingsCubit, SettingsState>(
      builder: (context, settingsState) {
        final domainMode = settingsState is SettingsLoaded
            ? settingsState.settings.themePreference.mode
            : domain.ThemeMode.system;

        return BlocBuilder<FontCubit, FontState>(
          builder: (context, fontState) {
            final fontFamily = fontState is FontLoaded
                ? fontState.fontFamily
                : FontConfig.defaultFont;

            return builder(
              buildLightTheme(fontFamily: fontFamily),
              buildDarkTheme(fontFamily: fontFamily),
              _mapThemeMode(domainMode),
            );
          },
        );
      },
    );
  }
}

