class ReverbChannels {
  static String userChannel(String userId) => 'App.User.$userId';
  static String tenantChannel(String tenantId) => 'App.Tenant.$tenantId';
  static String globalChannel() => 'App.Global';

  // Add other channel patterns here
}

/// Event names for Reverb events
class ReverbEvents {
  static const String permissionRequested = 'PermissionRequestedEvent';
  static const String permissionStatusChanged = 'PermissionStatusChangedEvent';
}
