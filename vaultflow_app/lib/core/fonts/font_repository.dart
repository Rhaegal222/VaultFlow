import 'package:shared_preferences/shared_preferences.dart';
import 'font_config.dart';

/// Repository for persisting font preferences
class FontRepository {
  static const String _fontKey = 'app_font_family';

  final SharedPreferences _prefs;

  FontRepository(this._prefs);

  /// Get the saved font family, or null if not set
  String? getSavedFont() {
    return _prefs.getString(_fontKey);
  }

  /// Save the font family preference
  Future<bool> saveFont(String fontFamily) async {
    return await _prefs.setString(_fontKey, fontFamily);
  }

  /// Get current font or default
  String getCurrentFont() {
    return getSavedFont() ?? FontConfig.defaultFont;
  }
}
