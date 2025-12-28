import 'package:equatable/equatable.dart';

/// Theme mode preference
enum ThemeMode {
  light,
  dark,
  system,
}

/// Navigation bar style preference
enum NavBarStyle {
  standard,
  pill,
  pillWithDot,
  attached,
}

/// Domain entity representing user's theme preferences
class ThemePreference extends Equatable {
  final ThemeMode mode;
  final String? customAccentColor;

  const ThemePreference({
    required this.mode,
    this.customAccentColor,
  });

  @override
  List<Object?> get props => [mode, customAccentColor];

  ThemePreference copyWith({
    ThemeMode? mode,
    String? customAccentColor,
  }) {
    return ThemePreference(
      mode: mode ?? this.mode,
      customAccentColor: customAccentColor ?? this.customAccentColor,
    );
  }

  static const system = ThemePreference(mode: ThemeMode.system);
  static const light = ThemePreference(mode: ThemeMode.light);
  static const dark = ThemePreference(mode: ThemeMode.dark);
}
