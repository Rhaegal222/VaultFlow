import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:vaultflow_app/features/profile/data/models/app_settings_model.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart';

/// Local data source for application settings using SharedPreferences
abstract class SettingsLocalDataSource {
  Future<AppSettingsModel> getSettings();
  Future<void> saveThemeMode(String mode);
  Future<void> saveNavBarStyle(String style);
  Future<void> saveLocale(String locale);
  Future<void> saveSettings(AppSettingsModel settings);
}

class SettingsLocalDataSourceImpl implements SettingsLocalDataSource {
  final SharedPreferences prefs;

  const SettingsLocalDataSourceImpl({required this.prefs});

  static const _keySettings = 'app_settings';
  static const _keyThemeMode = 'settings_theme_mode';
  static const _keyNavStyle = 'settings_nav_style';
  static const _keyLocale = 'settings_locale';

  @override
  Future<AppSettingsModel> getSettings() async {
    final settingsJson = prefs.getString(_keySettings);

    if (settingsJson != null) {
      final json = jsonDecode(settingsJson) as Map<String, dynamic>;
      return AppSettingsModel.fromJson(json);
    }

    // Return defaults if not stored
    return const AppSettingsModel(
      themePreference: ThemePreference.system,
      navBarStyle: NavBarStyle.pill,
      locale: 'en',
    );
  }

  @override
  Future<void> saveThemeMode(String mode) async {
    await prefs.setString(_keyThemeMode, mode);

    // Also update in full settings
    final settings = await getSettings();
    final ThemeMode themeMode;
    switch (mode.toLowerCase()) {
      case 'light':
        themeMode = ThemeMode.light;
        break;
      case 'dark':
        themeMode = ThemeMode.dark;
        break;
      default:
        themeMode = ThemeMode.system;
    }

    final updated = AppSettingsModel(
      themePreference: ThemePreference(mode: themeMode),
      navBarStyle: settings.navBarStyle,
      locale: settings.locale,
    );

    await saveSettings(updated);
  }

  @override
  Future<void> saveNavBarStyle(String style) async {
    await prefs.setString(_keyNavStyle, style);

    // Also update in full settings
    final settings = await getSettings();
    final NavBarStyle navStyle;
    switch (style.toLowerCase()) {
      case 'pill':
        navStyle = NavBarStyle.pill;
        break;
      case 'standard':
        navStyle = NavBarStyle.standard;
        break;
      case 'pillwithdot':
      case 'floating':
        navStyle = NavBarStyle.pillWithDot;
        break;
      default:
        navStyle = NavBarStyle.pill;
    }

    final updated = AppSettingsModel(
      themePreference: settings.themePreference,
      navBarStyle: navStyle,
      locale: settings.locale,
    );

    await saveSettings(updated);
  }

  @override
  Future<void> saveLocale(String locale) async {
    await prefs.setString(_keyLocale, locale);

    // Also update in full settings
    final settings = await getSettings();
    final updated = AppSettingsModel(
      themePreference: settings.themePreference,
      navBarStyle: settings.navBarStyle,
      locale: locale,
    );

    await saveSettings(updated);
  }

  @override
  Future<void> saveSettings(AppSettingsModel settings) async {
    final json = settings.toJson();
    await prefs.setString(_keySettings, jsonEncode(json));
  }
}

