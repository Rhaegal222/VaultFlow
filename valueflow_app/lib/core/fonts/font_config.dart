/// Centralized font configuration for the app.
/// Defines all available fonts that users can choose from.

class FontConfig {
  /// Default font family used when no preference is set
  static const String defaultFont = 'Nunito';

  /// List of available fonts (must match pubspec.yaml font families)
  static const List<AvailableFont> availableFonts = [
    AvailableFont(
      name: 'Nunito',
      displayName: 'Nunito',
      description: 'Rounded, friendly',
    ),
    AvailableFont(
      name: 'OpenSans',
      displayName: 'Open Sans',
      description: 'Clean, modern',
    ),
    AvailableFont(
      name: 'Outfit',
      displayName: 'Outfit',
      description: 'Geometric, bold',
    ),
    AvailableFont(
      name: 'Inter',
      displayName: 'Inter',
      description: 'Neutral, readable',
    ),
  ];

  /// Get font by name, returns default if not found
  static AvailableFont getFont(String name) {
    return availableFonts.firstWhere(
      (f) => f.name == name,
      orElse: () => availableFonts.first,
    );
  }
}

/// Represents an available font option
class AvailableFont {
  final String name;
  final String displayName;
  final String description;

  const AvailableFont({
    required this.name,
    required this.displayName,
    required this.description,
  });
}
