import 'dart:convert';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_preferences.dart';
import 'package:shared_preferences/shared_preferences.dart';

abstract class NotificationPreferencesLocalDataSource {
  Future<NotificationPreferences> getPreferences();
  Future<void> savePreferences(NotificationPreferences preferences);
}

class NotificationPreferencesLocalDataSourceImpl
    implements NotificationPreferencesLocalDataSource {
  final SharedPreferences _sharedPreferences;
  static const String _key = 'notification_preferences';

  NotificationPreferencesLocalDataSourceImpl({
    required SharedPreferences sharedPreferences,
  }) : _sharedPreferences = sharedPreferences;

  @override
  Future<NotificationPreferences> getPreferences() async {
    try {
      final jsonString = _sharedPreferences.getString(_key);
      if (jsonString != null) {
        return NotificationPreferences.fromJson(jsonDecode(jsonString));
      }
      return const NotificationPreferences();
    } catch (e) {
      throw CacheException('Failed to get notification preferences: $e');
    }
  }

  @override
  Future<void> savePreferences(NotificationPreferences preferences) async {
    try {
      final jsonString = jsonEncode(preferences.toJson());
      await _sharedPreferences.setString(_key, jsonString);
    } catch (e) {
      throw CacheException('Failed to save notification preferences: $e');
    }
  }
}

