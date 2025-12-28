/// Type-safe route definitions for the application.
///
/// This class provides compile-time safety for navigation by using
/// constants instead of magic strings. All routes should be accessed
/// through this class to prevent typos and runtime errors.
class AppRoutes {
  AppRoutes._();

  // ============================================================================
  // ROOT ROUTES
  // ============================================================================

  /// Splash/Loading screen - shown during app initialization
  static const String splash = '/';
  static const String loading = '/loading';

  // ============================================================================
  // AUTHENTICATION ROUTES
  // ============================================================================

  /// Login page
  static const String login = '/login';

  /// MFA verification page
  static const String mfaVerify = '/login/mfa-verify';

  /// Password reset page
  static const String passwordReset = '/login/password-reset';

  // ============================================================================
  // MAIN APP ROUTES (Shell Routes)
  // ============================================================================

  /// Dashboard page
  static const String dashboard = '/dashboard';

  /// Company section
  static const String company = '/company';

  /// User profile
  static const String profile = '/profile';

  /// Debug menu (dev only)
  static const String debug = '/debug';

  // ============================================================================
  // FEATURE ROUTES
  // ============================================================================

  /// Timestamp management
  static const String timestamp = '/timestamp';

  /// Activities/History
  static const String activities = '/activities';

  /// Locations
  static const String locations = '/locations';

  /// System health
  static const String systemHealth = '/system-health';

  // ============================================================================
  // ERROR ROUTES
  // ============================================================================

  /// Generic error page
  static const String error = '/error';

  /// Network error page
  static const String errorNetwork = '/error/network';

  /// Server error page
  static const String errorServer = '/error/server';

  /// Permission denied page
  static const String errorForbidden = '/error/forbidden';

  /// Unauthorized page
  static const String errorUnauthorized = '/error/unauthorized';

  /// Not found page
  static const String errorNotFound = '/error/not-found';

  // ============================================================================
  // PARAMETRIZED ROUTES
  // ============================================================================

  /// Error page with specific code
  ///
  /// Example: `AppRoutes.errorWithCode('TIME_SYNC')`
  static String errorWithCode(String code) => '/error/$code';

  /// Product details page
  ///
  /// Example: `AppRoutes.productDetails('123')`
  static String productDetails(String id) => '/products/$id';

  /// User profile by ID
  ///
  /// Example: `AppRoutes.userProfile(42)`
  static String userProfile(int userId) => '/users/$userId';

  /// Activity details
  ///
  /// Example: `AppRoutes.activityDetails('abc-123')`
  static String activityDetails(String activityId) => '/activities/$activityId';

  // ============================================================================
  // DIALOG ROUTES (Future - Dialog as Routes pattern)
  // ============================================================================

  /// Logout confirmation dialog
  static const String confirmLogout = '/confirm-logout';

  /// Delete confirmation dialog
  static const String confirmDelete = '/confirm-delete';

  // ============================================================================
  // HELPER METHODS
  // ============================================================================

  /// Check if a route is an error route
  static bool isErrorRoute(String route) => route.startsWith(error);

  /// Check if a route is a login route
  static bool isLoginRoute(String route) =>
      route == login || route.startsWith('$login/');

  /// Check if a route is a shell route (main app sections)
  static bool isShellRoute(String route) =>
      route == dashboard ||
      route == company ||
      route == profile ||
      route == debug;
}

/// Route names enum for better organization and type safety
enum RouteName {
  /// Splash/Loading
  splash,
  loading,

  /// Authentication
  login,
  mfaVerify,
  passwordReset,

  /// Main sections
  dashboard,
  home,
  company,
  profile,
  debug,

  /// Features
  timestamp,
  activities,
  locations,
  systemHealth,

  /// Errors
  error,
  errorNetwork,
  errorServer,
  errorForbidden,
  errorUnauthorized,
  errorNotFound,

  /// Parametrized
  productDetails,
  userProfile,
  activityDetails,

  /// Dialogs
  confirmLogout,
  confirmDelete,
}

/// Extension to convert RouteName to path
extension RouteNameExtension on RouteName {
  /// Get the route path for this route name
  String get path {
    switch (this) {
      case RouteName.splash:
        return AppRoutes.splash;
      case RouteName.loading:
        return AppRoutes.loading;
      case RouteName.login:
        return AppRoutes.login;
      case RouteName.mfaVerify:
        return AppRoutes.mfaVerify;
      case RouteName.passwordReset:
        return AppRoutes.passwordReset;
      case RouteName.dashboard:
        return AppRoutes.dashboard;
      case RouteName.company:
        return AppRoutes.company;
      case RouteName.profile:
        return AppRoutes.profile;
      case RouteName.debug:
        return AppRoutes.debug;
      case RouteName.timestamp:
        return AppRoutes.timestamp;
      case RouteName.activities:
        return AppRoutes.activities;
      case RouteName.locations:
        return AppRoutes.locations;
      case RouteName.systemHealth:
        return AppRoutes.systemHealth;
      case RouteName.error:
        return AppRoutes.error;
      case RouteName.errorNetwork:
        return AppRoutes.errorNetwork;
      case RouteName.errorServer:
        return AppRoutes.errorServer;
      case RouteName.errorForbidden:
        return AppRoutes.errorForbidden;
      case RouteName.errorUnauthorized:
        return AppRoutes.errorUnauthorized;
      case RouteName.errorNotFound:
        return AppRoutes.errorNotFound;
      case RouteName.confirmLogout:
        return AppRoutes.confirmLogout;
      case RouteName.confirmDelete:
        return AppRoutes.confirmDelete;
      default:
        throw UnimplementedError('Path for $this not implemented');
    }
  }
}
