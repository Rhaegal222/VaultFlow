// lib/core/services/navigation_service.dart
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';

/// Centralized and enhanced navigation service.
/// Combines the flexibility of imperative navigation (via GlobalKey)
/// with GoRouter capabilities and route state tracking.
class NavigationService {
  NavigationService._();
  static final NavigationService I = NavigationService._();

  /// Connect this to MaterialApp.router for context-less navigation.
  static final navigatorKey = GlobalKey<NavigatorState>();
  late GoRouter _router;

  NavigatorState? get _state => navigatorKey.currentState;

  String _lastGood = '/';
  String _error = '';
  String get lastGoodRoute => _lastGood;
  String get lastErrorRoute => _error;

  void attach(GoRouter router) {
    _router = router;
  }

  void updateMemory(String path, {required bool isError}) {
    if (isError) {
      _error = path;
    } else if (path.isNotEmpty && !path.startsWith('/error')) {
      _lastGood = path;
    }
  }

  String get currentPath {
    return _router.routeInformationProvider.value.uri.path;
  }

  bool _mustStayOnError(String target) {
    final issue = GetIt.I<SystemHealthCubit>().currentIssue;
    if (issue == null) return false;

    final isErrorTarget = target.startsWith('/error');
    return !isErrorTarget;
  }

  // GO / PUSH / REPLACE (with GoRouter)
  void goSafe(String route,
      {BuildContext? context, String reason = '', Object? extra}) {
    // INTEGRATION: Check before executing navigation
    if (_mustStayOnError(route)) {
      return;
    }

    final ctx = context ?? navigatorKey.currentContext;
    if (ctx == null) return;
    final cur = currentPath;
    if (cur == route) return;

    ctx.go(route, extra: extra);
  }

  void goNamedSafe(String name,
      {Map<String, String> pathParams = const {},
      Map<String, dynamic> query = const {},
      BuildContext? context}) {
    // Note: Named navigation is not blocked here because we don't know
    // the final path in advance. GoRouter redirect will handle the blocking.
    final ctx = context ?? navigatorKey.currentContext;
    if (ctx == null) return;

    ctx.goNamed(name, pathParameters: pathParams, queryParameters: query);
  }

  void replaceSafe(String location,
      {BuildContext? context, String reason = '', Object? extra}) {
    // INTEGRATION: Check before executing navigation
    if (_mustStayOnError(location)) {
      return;
    }

    final ctx = context ?? navigatorKey.currentContext;
    if (ctx == null) return;
    final cur = currentPath;
    if (cur == location) return;

    ctx.replace(location, extra: extra);
  }

  Future<T?> pushSafe<T extends Object?>(String location,
      {BuildContext? context, String reason = ''}) async {
    if (_mustStayOnError(location)) {
      return null;
    }

    final ctx = context ?? navigatorKey.currentContext;
    if (ctx == null) return null;

    return ctx.push<T>(location);
  }

  Future<bool> safePop<T extends Object?>({
    BuildContext? context,
    T? result,
    bool root = false,
  }) async {
    final nav = _getNavigator(context, root: root);
    if (nav == null || !nav.canPop()) return false;
    nav.pop<T>(result);
    return true;
  }

  Future<bool> maybePop<T extends Object?>({
    BuildContext? context,
    T? result,
    bool root = false,
  }) async {
    final nav = _getNavigator(context, root: root);
    if (nav == null) return false;
    return nav.maybePop<T>(result);
  }

  Future<bool> popToRoot({BuildContext? context, bool root = false}) async {
    final nav = _getNavigator(context, root: root);
    if (nav == null || !nav.canPop()) return false;
    nav.popUntil((route) => route.isFirst);
    return true;
  }

  Future<T?> push<T extends Object?>(Route<T> route,
      {BuildContext? context, bool root = false}) {
    final nav = _getNavigator(context, root: root);
    return nav!.push<T>(route);
  }

  Future<T?> pushNamed<T extends Object?>(
    String routeName, {
    Object? arguments,
    BuildContext? context,
    bool root = false,
  }) {
    final nav = _getNavigator(context, root: root);
    return nav!.pushNamed<T>(routeName, arguments: arguments);
  }

  Future<T?> replaceWithNamed<T extends Object?, TO extends Object?>(
    String routeName, {
    TO? result,
    Object? arguments,
    BuildContext? context,
    bool root = false,
  }) {
    final nav = _getNavigator(context, root: root);
    return nav!.pushReplacementNamed<T, TO>(
      routeName,
      arguments: arguments,
      result: result,
    );
  }

  Future<T?> pushNamedAndRemoveUntil<T extends Object?>(
    String routeName, {
    Object? arguments,
    bool Function(Route<dynamic>)? predicate,
    BuildContext? context,
    bool root = false,
  }) {
    final nav = _getNavigator(context, root: root);
    return nav!.pushNamedAndRemoveUntil<T>(
      routeName,
      predicate ?? (r) => false,
      arguments: arguments,
    );
  }

  bool canPop({BuildContext? context, bool root = false}) {
    final nav = _getNavigator(context, root: root);
    return nav?.canPop() ?? false;
  }

  NavigatorState? _getNavigator(BuildContext? context, {required bool root}) {
    if (context != null && context.mounted) {
      return Navigator.of(context, rootNavigator: root);
    }
    return _state;
  }
}

/// Ergonomic extension for widgets (unchanged).
extension BuildContextNavX on BuildContext {
  Future<bool> safePop<T extends Object?>({
    T? result,
    bool root = false,
  }) {
    if (!mounted) return Future.value(false);
    return NavigationService.I.safePop<T>(
      context: this,
      result: result,
      root: root,
    );
  }

  Future<bool> maybePopX<T extends Object?>({
    T? result,
    bool root = false,
  }) {
    if (!mounted) return Future.value(false);
    return NavigationService.I.maybePop<T>(
      context: this,
      result: result,
      root: root,
    );
  }

  Future<T?> pushNamedX<T extends Object?>(
    String routeName, {
    Object? arguments,
    bool root = false,
  }) {
    if (!mounted) return Future.value(null);
    return NavigationService.I.pushNamed<T>(
      routeName,
      arguments: arguments,
      context: this,
      root: root,
    );
  }

  Future<T?> replaceWithNamedX<T extends Object?, TO extends Object?>(
    String routeName, {
    TO? result,
    Object? arguments,
    bool root = false,
  }) {
    if (!mounted) return Future.value(null);
    return NavigationService.I.replaceWithNamed<T, TO>(
      routeName,
      result: result,
      arguments: arguments,
      context: this,
      root: root,
    );
  }

  Future<T?> pushNamedAndRemoveUntilX<T extends Object?>(
    String routeName, {
    Object? arguments,
    bool Function(Route<dynamic>)? predicate,
    bool root = false,
  }) {
    if (!mounted) return Future.value(null);
    return NavigationService.I.pushNamedAndRemoveUntil<T>(
      routeName,
      arguments: arguments,
      predicate: predicate,
      context: this,
      root: root,
    );
  }

  bool canPopX({bool root = false}) =>
      NavigationService.I.canPop(context: this, root: root);

  void popToRootX({bool root = false}) {
    if (!mounted) return;
    NavigationService.I.popToRoot(context: this, root: root);
  }
}

