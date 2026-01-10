import 'dart:ui';
import 'package:shared_preferences/shared_preferences.dart';
import 'locale_repository.dart';

class LocaleRepositoryImpl implements LocaleRepository {
  final SharedPreferences sharedPreferences;
  static const String _localeKey = 'app_locale';

  LocaleRepositoryImpl(this.sharedPreferences);

  @override
  Future<void> saveLocale(Locale locale) async {
    await sharedPreferences.setString(_localeKey, locale.languageCode);
  }

  @override
  Future<Locale?> getSavedLocale() async {
    final languageCode = sharedPreferences.getString(_localeKey);
    if (languageCode != null) {
      return Locale(languageCode);
    }
    return null;
  }
}
