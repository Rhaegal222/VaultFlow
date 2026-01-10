import 'package:shared_preferences/shared_preferences.dart';
import 'package:vaultflow_app/core/error/exception.dart';

/// Data source contract for navigation bar style local storage operations.
abstract class NavigationBarStyleLocalDataSource {
  /// Retrieves the raw style string from local storage.
  /// Returns null if no value is stored.
  Future<String?> getRawStyle();

  /// Persists the raw style string to local storage.
  /// Throws [CacheException] if the operation fails.
  Future<void> setRawStyle(String value);
}

/// Implementation of NavigationBarStyleLocalDataSource using SharedPreferences.
class NavigationBarStyleLocalDataSourceImpl
    implements NavigationBarStyleLocalDataSource {
  final SharedPreferences prefs;

  /// Storage key for the navigation bar style preference
  static const String key = 'navbar_style';

  NavigationBarStyleLocalDataSourceImpl(this.prefs);

  @override
  Future<String?> getRawStyle() async {
    try {
      return prefs.getString(key);
    } catch (e) {
      throw CacheException('Failed to read navbar style from storage');
    }
  }

  @override
  Future<void> setRawStyle(String value) async {
    try {
      final success = await prefs.setString(key, value);
      if (!success) {
        throw CacheException('Failed to write navbar style to storage');
      }
    } catch (e) {
      throw CacheException('Failed to write navbar style to storage');
    }
  }
}

