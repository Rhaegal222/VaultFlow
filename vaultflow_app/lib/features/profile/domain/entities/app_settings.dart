import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/profile/domain/entities/theme_preference.dart';

/// Domain entity representing application settings and user preferences
class AppSettings extends Equatable {
  final ThemePreference themePreference;
  final NavBarStyle navBarStyle;
  final String locale;

  const AppSettings({
    required this.themePreference,
    required this.navBarStyle,
    this.locale = 'en',
  });

  @override
  List<Object?> get props => [themePreference, navBarStyle, locale];

  AppSettings copyWith({
    ThemePreference? themePreference,
    NavBarStyle? navBarStyle,
    String? locale,
  }) {
    return AppSettings(
      themePreference: themePreference ?? this.themePreference,
      navBarStyle: navBarStyle ?? this.navBarStyle,
      locale: locale ?? this.locale,
    );
  }

  factory AppSettings.defaults() => const AppSettings(
        themePreference: ThemePreference.system,
        navBarStyle: NavBarStyle.pill,
        locale: 'en',
      );
}

