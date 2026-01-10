import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/mockups/realistic_phone_mockup.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/settings_cubit.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/settings_state.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart'
    as domain;
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class ThemePicker extends StatelessWidget {
  const ThemePicker({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final settingsState = context.watch<SettingsCubit>().state;
    final currentMode = settingsState is SettingsLoaded
        ? settingsState.settings.themePreference.mode
        : domain.ThemeMode.system;

    return Column(
      children: [
        // Theme cards orizzontali
        Row(
          children: [
            Expanded(
              child: _buildThemeCard(
                tt: tt,
                cs: cs,
                mode: domain.ThemeMode.light,
                label: context.l10n.profile_theme_light,
                icon: PhosphorIcons.sun(PhosphorIconsStyle.light),
                isSelected: currentMode == domain.ThemeMode.light,
                onTap: () => context
                    .read<SettingsCubit>()
                    .changeThemeMode(domain.ThemeMode.light),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildThemeCard(
                tt: tt,
                cs: cs,
                mode: domain.ThemeMode.dark,
                label: context.l10n.profile_theme_dark,
                icon: PhosphorIcons.moon(PhosphorIconsStyle.light),
                isSelected: currentMode == domain.ThemeMode.dark,
                onTap: () => context
                    .read<SettingsCubit>()
                    .changeThemeMode(domain.ThemeMode.dark),
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),

        // System theme option
        _buildSystemOption(context, currentMode),
      ],
    );
  }

  Widget _buildThemeCard({
    required TextTheme tt,
    required ColorScheme cs,
    required domain.ThemeMode mode,
    required String label,
    required IconData icon,
    required bool isSelected,
    required VoidCallback onTap,
  }) {
    // Map domain ThemeMode to UI ThemeMode for the mockup
    final uiMode =
        mode == domain.ThemeMode.light ? ThemeMode.light : ThemeMode.dark;

    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: isSelected ? cs.primaryContainer : cs.surfaceContainerLow,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isSelected
                ? cs.primary
                : cs.outlineVariant.withValues(alpha: 0.5),
            width: isSelected ? 2 : 1,
          ),
        ),
        child: Column(
          children: [
            RealisticPhoneMockup(mode: uiMode, iconData: icon),
            const SizedBox(height: 12),
            Text(
              label,
              style: tt.titleSmall?.copyWith(
                fontWeight: isSelected ? FontWeight.w600 : FontWeight.w500,
                color: isSelected ? cs.primary : cs.onSurface,
              ),
            ),
            const SizedBox(height: 4),
            AnimatedContainer(
              duration: const Duration(milliseconds: 200),
              width: isSelected ? 24 : 20,
              height: isSelected ? 24 : 20,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: isSelected ? cs.primary : Colors.transparent,
                border: Border.all(
                  color: isSelected
                      ? cs.primary
                      : cs.outlineVariant.withValues(alpha: 0.5),
                  width: 2,
                ),
              ),
              child: isSelected
                  ? Icon(Icons.check, size: 16, color: cs.onPrimary)
                  : null,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSystemOption(
      BuildContext context, domain.ThemeMode currentMode) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final isSystem = currentMode == domain.ThemeMode.system;

    return GestureDetector(
      onTap: () => context
          .read<SettingsCubit>()
          .changeThemeMode(domain.ThemeMode.system),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: isSystem
              ? cs.primaryContainer.withValues(alpha: 0.5)
              : cs.surfaceContainerLow,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isSystem
                ? cs.primary
                : cs.outlineVariant.withValues(alpha: 0.5),
            width: isSystem ? 2 : 1,
          ),
        ),
        child: Row(
          children: [
            Container(
              width: 48,
              height: 48,
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    Colors.orange.withValues(alpha: 0.2),
                    Colors.blue.withValues(alpha: 0.2),
                  ],
                ),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(
                PhosphorIcons.deviceMobile(PhosphorIconsStyle.light),
                color: isSystem ? cs.primary : cs.onSurfaceVariant,
                size: 24,
              ),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    context.l10n.profile_theme_system,
                    style: tt.titleMedium?.copyWith(
                      fontWeight: isSystem ? FontWeight.w600 : FontWeight.w500,
                      color: isSystem ? cs.primary : cs.onSurface,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    context.l10n.profile_theme_system_sub,
                    style: Theme.of(
                      context,
                    ).textTheme.bodySmall?.copyWith(color: cs.onSurfaceVariant),
                  ),
                ],
              ),
            ),
            AnimatedContainer(
              duration: const Duration(milliseconds: 200),
              width: isSystem ? 24 : 20,
              height: isSystem ? 24 : 20,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: isSystem ? cs.primary : Colors.transparent,
                border: Border.all(
                  color: isSystem
                      ? cs.primary
                      : cs.outlineVariant.withValues(alpha: 0.5),
                  width: 2,
                ),
              ),
              child: isSystem
                  ? Icon(Icons.check, size: 16, color: cs.onPrimary)
                  : null,
            ),
          ],
        ),
      ),
    );
  }
}

