// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: constant_identifier_names

/// Mappa completa delle guardie per ciascuna rotta.
const Map<String, List<String>> routeGuards = {
  '/': ['system', 'auth:guest'],
  '/dashboard': ['system', 'auth:required', 'auth'],
  '/dashboard/desktop-auth': ['system', 'auth:required', 'auth'],
  '/dashboard/desktop-qr': ['system', 'auth:required', 'auth'],
  '/debug': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/database': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/debug-ui': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/debug-ui/datetime': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/debug-ui/display': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/debug-ui/inputs': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/debug-ui/layout-actions': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/debug-ui/loaders': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/debug-ui/selection': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/location': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/logs': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/notifications': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/system': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/worker': ['system', 'auth:required', 'auth', 'dev_only'],
  '/debug/worker/:workerKey': ['system', 'auth:required', 'auth', 'dev_only'],
  '/error-connection': ['system', 'auth:guest', 'error:no_connection'],
  '/error-location': ['system', 'auth:guest', 'error:location_services_off'],
  '/error-location-permission': ['system', 'auth:guest', 'error:location_permission_denied'],
  '/error-server-unreachable': ['system', 'auth:guest', 'error:server_unreachable'],
  '/error-time': ['system', 'auth:guest', 'error:time_sync_error'],
  '/login': ['auth:guest', 'system:connection', 'system:timeok'],
  '/login/forgot-password': ['auth:guest', 'system:connection', 'system:timeok'],
  '/login/mfa-verify': ['auth:guest', 'system:connection', 'system:timeok'],
  '/profile': ['system', 'auth:required', 'auth'],
  '/profile/customizations': ['system', 'auth:required', 'auth', 'dev_only'],
  '/profile/customizations/buttons': ['system', 'auth:required', 'auth', 'dev_only'],
  '/profile/customizations/language': ['system', 'auth:required', 'auth', 'dev_only'],
  '/profile/customizations/navbar': ['system', 'auth:required', 'auth', 'dev_only'],
  '/profile/customizations/theme': ['system', 'auth:required', 'auth', 'dev_only'],
  '/profile/support': ['system', 'auth:required', 'auth'],
  '/profile/support/issues': ['system', 'auth:required', 'auth'],
  '/profile/support/manage-issues': ['system', 'auth:required', 'auth', 'dev_only'],
  '/profile/support/report': ['system', 'auth:required', 'auth'],
};

/// Mappa errori di sistema.
const Map<String, String> errorRoutes = {
  'location_permission_denied': '/error-location-permission',
  'location_services_off': '/error-location',
  'no_connection': '/error-connection',
  'server_unreachable': '/error-server-unreachable',
  'time_sync_error': '/error-time',
};

bool hasGuards(String fullPath) => routeGuards.containsKey(fullPath);

/// Helpers usati dal router/guard-engine.
List<String>? guardSpecsForPath(String fullPath) => routeGuards[fullPath];
String? errorRouteFor(String issueCode) => errorRoutes[issueCode];
