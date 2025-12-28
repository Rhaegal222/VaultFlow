abstract class NotificationRemoteConfigAdapter {
  Future<void> fetchAndActivate();
  bool getBool(String key);
  String getString(String key);
  int getInt(String key);
}

class NotificationRemoteConfigAdapterImpl
    implements NotificationRemoteConfigAdapter {
  // In the future, inject FirebaseRemoteConfig here

  @override
  Future<void> fetchAndActivate() async {
    // Stub implementation
    return;
  }

  @override
  bool getBool(String key) {
    // Stub: return default values or check local overrides
    return false;
  }

  @override
  String getString(String key) {
    return '';
  }

  @override
  int getInt(String key) {
    return 0;
  }
}
