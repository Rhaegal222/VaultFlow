// lib/app/config/feature_flags.dart
// ============================================================================
// Feature Flags - Centralized configuration for optional app features
// ============================================================================
//
// HOW TO USE:
// Set flags to `false` to disable features that require external configuration.
// This is especially useful for:
// - New project clones before Firebase is configured
// - Development without backend services
// - Testing specific features in isolation
//
// ============================================================================

/// Centralized feature flags for the VaultFlow app.
/// Toggle these to enable/disable major app features.
class FeatureFlags {
  FeatureFlags._();

  // ===========================================================================
  // 🔥 FIREBASE
  // ===========================================================================
  // Set to `false` if you don't have google-services.json configured.
  // This will disable: Push Notifications, Firebase Auth, Analytics, etc.

  /// Master switch for all Firebase features.
  /// Set to `false` to run the app without Firebase configuration.
  static const bool firebaseEnabled = false;

  // ===========================================================================
  // 📱 PUSH NOTIFICATIONS
  // ===========================================================================
  // Requires Firebase to be enabled

  /// Enable Firebase Cloud Messaging for push notifications.
  static bool get pushNotificationsEnabled => firebaseEnabled;

  // ===========================================================================
  // 🔐 AUTHENTICATION
  // ===========================================================================

  /// Enable user session restore on app launch.
  /// Set to `false` to always start at the login screen.
  static const bool autoRestoreSession = false;

  // ===========================================================================
  // 🔔 REAL-TIME NOTIFICATIONS (Reverb/WebSocket)
  // ===========================================================================

  /// Enable WebSocket connection for real-time updates.
  static const bool realtimeNotificationsEnabled = true;

  // ===========================================================================
  // 📍 BACKGROUND TASKS
  // ===========================================================================

  /// Enable background task scheduling.
  static const bool backgroundTasksEnabled = true;

  // ===========================================================================
  // 📍 LOCATION SERVICES
  // ===========================================================================

  /// Require location permission to access the dashboard.
  static const bool requireLocationPermission = false;

  // ===========================================================================
  // 🩺 SYSTEM HEALTH CHECKS
  // ===========================================================================

  /// Run system health checks on app startup.
  static const bool systemHealthChecksEnabled = true;

  // ===========================================================================
  // 🐛 DEBUG
  // ===========================================================================

  /// Enable verbose logging for feature flag decisions.
  static const bool logFeatureFlagDecisions = true;
}
