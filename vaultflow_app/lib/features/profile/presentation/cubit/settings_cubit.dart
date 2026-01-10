import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/get_app_settings.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/update_nav_style.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/update_theme_mode.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/settings_state.dart';

/// Cubit for managing application settings state
class SettingsCubit extends Cubit<SettingsState> {
  final GetAppSettings getAppSettings;
  final UpdateThemeMode updateThemeMode;
  final UpdateNavStyle updateNavStyle;

  SettingsCubit({
    required this.getAppSettings,
    required this.updateThemeMode,
    required this.updateNavStyle,
  }) : super(SettingsInitial());

  /// Load settings from storage
  Future<void> loadSettings() async {
    emit(SettingsLoading());

    final result = await getAppSettings(NoParams());

    result.fold(
      (failure) => emit(const SettingsError('Failed to load settings')),
      (settings) => emit(SettingsLoaded(settings)),
    );
  }

  /// Update theme mode
  Future<void> changeThemeMode(ThemeMode mode) async {
    final currentState = state;
    if (currentState is! SettingsLoaded) return;

    emit(SettingsLoading());

    final result = await updateThemeMode(mode);

    result.fold(
      (failure) {
        emit(SettingsLoaded(currentState.settings));
        emit(const SettingsError('Failed to update theme mode'));
      },
      (_) async {
        // Reload settings to get updated state
        await loadSettings();
      },
    );
  }

  /// Update navigation bar style
  Future<void> changeNavStyle(NavBarStyle style) async {
    final currentState = state;
    if (currentState is! SettingsLoaded) return;

    emit(SettingsLoading());

    final result = await updateNavStyle(style);

    result.fold(
      (failure) {
        emit(SettingsLoaded(currentState.settings));
        emit(const SettingsError('Failed to update nav style'));
      },
      (_) async {
        // Reload settings to get updated state
        await loadSettings();
      },
    );
  }
}

