/// App Permissions - Template
///
/// Define your application's permissions and roles here.
/// Each permission class should group related permissions for a feature/module.
///
/// Example usage:
/// ```dart
/// if (user.hasPermission(AppPermissions.users.read)) {
///   // Show users list
/// }
/// ```

class AppPermissions {
  // ─────────────────────────────────────────────────────────────────────────
  // Core Permissions
  // ─────────────────────────────────────────────────────────────────────────
  static const debug = _Debug();
  static const users = _Users();
  static const roles = _Roles();
  static const settings = _Settings();

  // ─────────────────────────────────────────────────────────────────────────
  // Feature Permissions (Add your feature-specific permissions here)
  // ─────────────────────────────────────────────────────────────────────────
  // static const yourFeature = _YourFeature();
}

// ═══════════════════════════════════════════════════════════════════════════
// CORE PERMISSION CLASSES
// ═══════════════════════════════════════════════════════════════════════════

/// Debug permissions - for development/admin features
class _Debug {
  const _Debug();
  final read = 'read-debug';
  final logs = 'read-logs';
}

/// User management permissions
class _Users {
  const _Users();
  final create = 'create-users';
  final read = 'read-users';
  final update = 'update-users';
  final delete = 'delete-users';
  final search = 'search-users';
}

/// Role management permissions
class _Roles {
  const _Roles();
  final create = 'create-roles';
  final read = 'read-roles';
  final assign = 'assign-roles';
}

/// Application settings permissions
class _Settings {
  const _Settings();
  final read = 'read-settings';
  final update = 'update-settings';
}

// ═══════════════════════════════════════════════════════════════════════════
// FEATURE PERMISSION CLASSES
// Add your feature-specific permission classes below
// ═══════════════════════════════════════════════════════════════════════════

// Example:
// class _YourFeature {
//   const _YourFeature();
//   final create = 'create-your-feature';
//   final read = 'read-your-feature';
//   final update = 'update-your-feature';
//   final delete = 'delete-your-feature';
// }
