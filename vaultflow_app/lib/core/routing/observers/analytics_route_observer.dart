import 'package:flutter/material.dart';

/// Route observer for analytics and logging.
///
/// Tracks navigation events and logs screen views for analytics purposes.
/// This provides a foundation for future Firebase Analytics integration.
class AnalyticsRouteObserver extends NavigatorObserver {
  AnalyticsRouteObserver();

  @override
  void didPush(Route route, Route? previousRoute) {
    _logNavigation('push', route, previousRoute);
  }

  @override
  void didPop(Route route, Route? previousRoute) {
    _logNavigation('pop', route, previousRoute);
  }

  @override
  void didReplace({Route? newRoute, Route? oldRoute}) {
    if (newRoute != null) {
      _logNavigation('replace', newRoute, oldRoute);
    }
  }

  @override
  void didRemove(Route route, Route? previousRoute) {
    _logNavigation('remove', route, previousRoute);
  }

  void _logNavigation(String action, Route route, Route? previousRoute) {
    final routeName = route.settings.name;

    if (routeName != null) {
      // Logging removed as per user request (Superfluous UI logs)

      // TODO: Integrate with Firebase Analytics when ready
      // FirebaseAnalytics.instance.logScreenView(
      //   screenName: routeName,
      //   screenClass: route.runtimeType.toString(),
      // );
    }
  }
}

/// Simple analytics observer that only logs screen views
class SimpleAnalyticsObserver extends NavigatorObserver {
  SimpleAnalyticsObserver();

  @override
  void didPush(Route route, Route? previousRoute) {
    if (route.settings.name != null) {
      // Logging removed
    }
  }
}
