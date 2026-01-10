import 'package:vaultflow_app/features/profile/domain/entities/app_settings.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart';

/// Data model for AppSettings with local storage serialization
class AppSettingsModel extends AppSettings {
  const AppSettingsModel({
    required super.themePreference,
    required super.navBarStyle,
    super.locale,
  });

  /// Create from local storage JSON
  factory AppSettingsModel.fromJson(Map<String, dynamic> json) {
    return AppSettingsModel(
      themePreference: ThemePreference(
        mode: _themeModeFromString(json['themeMode'] as String? ?? 'system'),
        customAccentColor: json['customAccentColor'] as String?,
      ),
      navBarStyle:
          _navBarStyleFromString(json['navBarStyle'] as String? ?? 'pill'),
      locale: json['locale'] as String? ?? 'en',
    );
  }

  /// Convert to local storage JSON
  Map<String, dynamic> toJson() {
    return {
      'themeMode': _themeModeToString(themePreference.mode),
      if (themePreference.customAccentColor != null)
        'customAccentColor': themePreference.customAccentColor,
      'navBarStyle': _navBarStyleToString(navBarStyle),
      'locale': locale,
    };
  }

  /// Convert from domain entity
  factory AppSettingsModel.fromEntity(AppSettings entity) {
    return AppSettingsModel(
      themePreference: entity.themePreference,
      navBarStyle: entity.navBarStyle,
      locale: entity.locale,
    );
  }

  /// Convert to domain entity
  AppSettings toEntity() {
    return AppSettings(
      themePreference: themePreference,
      navBarStyle: navBarStyle,
      locale: locale,
    );
  }

  // Helper methods for enum serialization
  static ThemeMode _themeModeFromString(String value) {
    switch (value.toLowerCase()) {
      case 'light':
        return ThemeMode.light;
      case 'dark':
        return ThemeMode.dark;
      case 'system':
      default:
        return ThemeMode.system;
    }
  }

  static String _themeModeToString(ThemeMode mode) {
    return mode.toString().split('.').last;
  }

  static NavBarStyle _navBarStyleFromString(String value) {
    switch (value.toLowerCase()) {
      case 'pill':
        return NavBarStyle.pill;
      case 'standard':
        return NavBarStyle.standard;
      case 'pillwithdot':
      case 'floating': // Legacy support
        return NavBarStyle.pillWithDot;
      default:
        return NavBarStyle.pill;
    }
  }

  static String _navBarStyleToString(NavBarStyle style) {
    return style.toString().split('.').last;
  }
}

