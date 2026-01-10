// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: constant_identifier_names, prefer_const_constructors

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/presentation/routing/app_route_node.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/app_pages.g.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';

abstract class Routes {
  // --- TOP LEVEL & SHELL ROUTES ---
  static const String loading = '/';
  static const String login = '/login';
  static const String errorConnection = '/error-connection';
  static const String errorLocation = '/error-location';
  static const String errorLocationPermission = '/error-location-permission';
  static const String errorServerUnreachable = '/error-server-unreachable';
  static const String errorTime = '/error-time';
  static const String dashboard = '/dashboard';
  static const String profile = '/profile';
  static const String debug = '/debug';

  // --- FULL PATHS ---
  static const String loginTwoFactorVerify = '/login/mfa-verify';
  static const String loginForgotPassword = '/login/forgot-password';
  static const String dashboardDesktopAuthorizationQr =
      '/dashboard/desktop-auth';
  static const String dashboardLoginDesktopQr = '/dashboard/desktop-qr';
  static const String profileCustomizations = '/profile/customizations';
  static const String profileCustomizationsTheme =
      '/profile/customizations/theme';
  static const String profileCustomizationsNavbar =
      '/profile/customizations/navbar';
  static const String profileCustomizationsLanguage =
      '/profile/customizations/language';
  static const String profileCustomizationsButtons =
      '/profile/customizations/buttons';
  static const String profileSupport = '/profile/support';
  static const String profileSupportSupportReport = '/profile/support/report';
  static const String profileSupportSupportIssues = '/profile/support/issues';
  static const String profileSupportSupportManageIssues =
      '/profile/support/manage-issues';
  static const String debugDebugLocation = '/debug/location';
  static const String debugDebugLogs = '/debug/logs';
  static const String debugDebugWorker = '/debug/worker';
  static const String debugDebugWorkerDebugWorkerDetail =
      '/debug/worker/:workerKey';
  static const String debugDebugNotifications = '/debug/notifications';
  static const String debugDebugSystem = '/debug/system';
  static const String debugDebugDatabase = '/debug/database';
  static const String debugDebugUi = '/debug/debug-ui';
  static const String debugDebugUiDebugUiInputs = '/debug/debug-ui/inputs';
  static const String debugDebugUiDebugUiSelection =
      '/debug/debug-ui/selection';
  static const String debugDebugUiDebugUiDatetime = '/debug/debug-ui/datetime';
  static const String debugDebugUiDebugUiLoaders = '/debug/debug-ui/loaders';
  static const String debugDebugUiDebugUiDisplay = '/debug/debug-ui/display';
  static const String debugDebugUiDebugUiLayoutActions =
      '/debug/debug-ui/layout-actions';

  // --- RELATIVE PATHS (for nested navigation) ---
  static const String twoFactorVerifyRelative = 'mfa-verify';
  static const String forgotPasswordRelative = 'forgot-password';
  static const String desktopAuthorizationQrRelative = 'desktop-auth';
  static const String loginDesktopQrRelative = 'desktop-qr';
  static const String customizationsRelative = 'customizations';
  static const String themeRelative = 'theme';
  static const String navbarRelative = 'navbar';
  static const String languageRelative = 'language';
  static const String buttonsRelative = 'buttons';
  static const String supportRelative = 'support';
  static const String supportReportRelative = 'report';
  static const String supportIssuesRelative = 'issues';
  static const String supportManageIssuesRelative = 'manage-issues';
  static const String debugLocationRelative = 'location';
  static const String debugLogsRelative = 'logs';
  static const String debugWorkerRelative = 'worker';
  static const String debugWorkerDetailRelative = ':workerKey';
  static const String debugNotificationsRelative = 'notifications';
  static const String debugSystemRelative = 'system';
  static const String debugDatabaseRelative = 'database';
  static const String debugUiRelative = 'debug-ui';
  static const String debugUiInputsRelative = 'inputs';
  static const String debugUiSelectionRelative = 'selection';
  static const String debugUiDatetimeRelative = 'datetime';
  static const String debugUiLoadersRelative = 'loaders';
  static const String debugUiDisplayRelative = 'display';
  static const String debugUiLayoutActionsRelative = 'layout-actions';

  // --- ROUTE NAMES (for named navigation) ---
  static const String profileCustomizationsButtonsName = 'buttons';
  static const String profileCustomizationsName = 'customizations';
  static const String dashboardName = 'dashboard';
  static const String debugName = 'debug';
  static const String debugDebugDatabaseName = 'debugDatabase';
  static const String debugDebugLocationName = 'debugLocation';
  static const String debugDebugLogsName = 'debugLogs';
  static const String debugDebugNotificationsName = 'debugNotifications';
  static const String debugDebugSystemName = 'debugSystem';
  static const String debugDebugUiName = 'debugUi';
  static const String debugDebugUiDebugUiDatetimeName = 'debugUiDatetime';
  static const String debugDebugUiDebugUiDisplayName = 'debugUiDisplay';
  static const String debugDebugUiDebugUiInputsName = 'debugUiInputs';
  static const String debugDebugUiDebugUiLayoutActionsName =
      'debugUiLayoutActions';
  static const String debugDebugUiDebugUiLoadersName = 'debugUiLoaders';
  static const String debugDebugUiDebugUiSelectionName = 'debugUiSelection';
  static const String debugDebugWorkerName = 'debugWorker';
  static const String debugDebugWorkerDebugWorkerDetailName =
      'debugWorkerDetail';
  static const String dashboardDesktopAuthorizationQrName =
      'desktopAuthorizationQr';
  static const String errorConnectionName = 'errorConnection';
  static const String errorLocationName = 'errorLocation';
  static const String errorLocationPermissionName = 'errorLocationPermission';
  static const String errorServerUnreachableName = 'errorServerUnreachable';
  static const String errorTimeName = 'errorTime';
  static const String loginForgotPasswordName = 'forgotPassword';
  static const String profileCustomizationsLanguageName = 'language';
  static const String loadingName = 'loading';
  static const String loginName = 'login';
  static const String dashboardLoginDesktopQrName = 'loginDesktopQr';
  static const String profileCustomizationsNavbarName = 'navbar';
  static const String profileName = 'profile';
  static const String profileSupportName = 'support';
  static const String profileSupportSupportIssuesName = 'supportIssues';
  static const String profileSupportSupportManageIssuesName =
      'supportManageIssues';
  static const String profileSupportSupportReportName = 'supportReport';
  static const String profileCustomizationsThemeName = 'theme';
  static const String loginTwoFactorVerifyName = 'twoFactorVerify';

  // --- GETTER ---
  static List<RouteBase> get goRoutes => _buildGoRoutes(generatedRouteTree);
  static List<AppRouteNode> get routeTree => generatedRouteTree;
}

/// Struttura dati che rappresenta l'albero delle rotte.
final List<AppRouteNode> generatedRouteTree = [
  AppRouteNode(
    path: Routes.loading,
    name: Routes.loadingName,
    builder: (_, __) => const LoadingPage(),
  ),
  AppRouteNode(
    path: Routes.login,
    name: Routes.loginName,
    builder: (_, __) => const LoginPage(),
    children: [
      AppRouteNode(
        path: Routes.twoFactorVerifyRelative,
        name: Routes.loginTwoFactorVerifyName,
        builder: (_, __) => const TwoFactorVerifyPage(),
      ),
      AppRouteNode(
        path: Routes.forgotPasswordRelative,
        name: Routes.loginForgotPasswordName,
        builder: (_, __) => const ForgotPasswordPage(),
      ),
    ],
  ),
  AppRouteNode(
    path: Routes.errorConnection,
    name: Routes.errorConnectionName,
    builder: (_, __) => const ErrorConnectionPage(),
  ),
  AppRouteNode(
    path: Routes.errorServerUnreachable,
    name: Routes.errorServerUnreachableName,
    builder: (_, __) => const ErrorServerUnreachablePage(),
  ),
  AppRouteNode(
    path: Routes.errorLocation,
    name: Routes.errorLocationName,
    builder: (_, __) => const ErrorLocationPage(),
  ),
  AppRouteNode(
    path: Routes.errorLocationPermission,
    name: Routes.errorLocationPermissionName,
    builder: (_, __) => const ErrorLocationPermissionPage(),
  ),
  AppRouteNode(
    path: Routes.errorTime,
    name: Routes.errorTimeName,
    builder: (_, __) => const ErrorTimePage(),
  ),
  AppRouteNode(
    path: Routes.dashboard,
    name: Routes.dashboardName,
    builder: (_, __) => const DashboardPage(),
    children: [
      AppRouteNode(
        path: Routes.desktopAuthorizationQrRelative,
        name: Routes.dashboardDesktopAuthorizationQrName,
        builder: (_, __) => const DesktopAuthorizationQrPage(),
      ),
      AppRouteNode(
        path: Routes.loginDesktopQrRelative,
        name: Routes.dashboardLoginDesktopQrName,
        builder: (_, __) => const DesktopLoginQrPage(),
      ),
    ],
  ),
  AppRouteNode(
    path: Routes.profile,
    name: Routes.profileName,
    builder: (_, __) => const ProfileMenuPage(),
    children: [
      AppRouteNode(
        path: Routes.customizationsRelative,
        name: Routes.profileCustomizationsName,
        builder: (_, __) => const CustomizationsMenuPage(),
        children: [
          AppRouteNode(
            path: Routes.themeRelative,
            name: Routes.profileCustomizationsThemeName,
            builder: (_, __) => const CustomizationsThemePage(),
          ),
          AppRouteNode(
            path: Routes.navbarRelative,
            name: Routes.profileCustomizationsNavbarName,
            builder: (_, __) => const CustomizationsNavbarPage(),
          ),
          AppRouteNode(
            path: Routes.languageRelative,
            name: Routes.profileCustomizationsLanguageName,
            builder: (_, __) => const CustomizationsLanguagePage(),
          ),
        ],
      ),
      AppRouteNode(
        path: Routes.supportRelative,
        name: Routes.profileSupportName,
        builder: (_, __) => const SupportMenuPage(),
        children: [
          AppRouteNode(
            path: Routes.supportReportRelative,
            name: Routes.profileSupportSupportReportName,
            builder: (_, __) => const ReportIssuePage(),
          ),
          AppRouteNode(
            path: Routes.supportIssuesRelative,
            name: Routes.profileSupportSupportIssuesName,
            builder: (_, __) => const MyIssuesPage(),
          ),
          AppRouteNode(
            path: Routes.supportManageIssuesRelative,
            name: Routes.profileSupportSupportManageIssuesName,
            builder: (_, __) => const ManageIssuesPage(),
          ),
        ],
      ),
    ],
  ),
  AppRouteNode(
    path: Routes.debug,
    name: Routes.debugName,
    builder: (_, __) => const DebugMenuPage(),
    children: [
      AppRouteNode(
        path: Routes.debugLocationRelative,
        name: Routes.debugDebugLocationName,
        builder: (_, __) => const DebugLocationPage(),
      ),
      AppRouteNode(
        path: Routes.debugLogsRelative,
        name: Routes.debugDebugLogsName,
        builder: (_, __) => const DebugLogsPage(),
      ),
      AppRouteNode(
        path: Routes.debugWorkerRelative,
        name: Routes.debugDebugWorkerName,
        builder: (_, __) => const DebugWorkerPage(),
        children: [
          AppRouteNode(
            path: Routes.debugWorkerDetailRelative,
            name: Routes.debugDebugWorkerDebugWorkerDetailName,
            builder: (_, __) => const WorkerDetailPage(),
          ),
        ],
      ),
      AppRouteNode(
        path: Routes.debugNotificationsRelative,
        name: Routes.debugDebugNotificationsName,
        builder: (_, __) => const NotificationDebugPage(),
      ),
      AppRouteNode(
        path: Routes.debugSystemRelative,
        name: Routes.debugDebugSystemName,
        builder: (_, __) => const DebugSystemPage(),
      ),
      AppRouteNode(
        path: Routes.debugDatabaseRelative,
        name: Routes.debugDebugDatabaseName,
        builder: (_, __) => const DebugDatabasePage(),
      ),
      AppRouteNode(
        path: Routes.debugUiRelative,
        name: Routes.debugDebugUiName,
        builder: (_, __) => const DebugUiMenuPage(),
        children: [
          AppRouteNode(
            path: Routes.debugUiInputsRelative,
            name: Routes.debugDebugUiDebugUiInputsName,
            builder: (_, __) => const DebugUiInputsPage(),
          ),
          AppRouteNode(
            path: Routes.debugUiSelectionRelative,
            name: Routes.debugDebugUiDebugUiSelectionName,
            builder: (_, __) => const DebugUiSelectionPage(),
          ),
          AppRouteNode(
            path: Routes.debugUiDatetimeRelative,
            name: Routes.debugDebugUiDebugUiDatetimeName,
            builder: (_, __) => const DebugUiDatetimePage(),
          ),
          AppRouteNode(
            path: Routes.debugUiLoadersRelative,
            name: Routes.debugDebugUiDebugUiLoadersName,
            builder: (_, __) => const DebugUiLoadersPage(),
          ),
          AppRouteNode(
            path: Routes.debugUiDisplayRelative,
            name: Routes.debugDebugUiDebugUiDisplayName,
            builder: (_, __) => const DebugUiDisplayPage(),
          ),
          AppRouteNode(
            path: Routes.debugUiLayoutActionsRelative,
            name: Routes.debugDebugUiDebugUiLayoutActionsName,
            builder: (_, __) => const DebugUiLayoutActionsPage(),
          ),
        ],
      ),
    ],
  ),
];

List<RouteBase> _buildGoRoutes(List<AppRouteNode> nodes) {
  return nodes.map((node) {
    return GoRoute(
      path: node.path,
      name: node.name,
      pageBuilder: (context, state) {
        return MaterialPage(
          key: state.pageKey,
          child: node.builder(context, state),
        );
      },
      routes: node.children.isNotEmpty ? _buildGoRoutes(node.children) : [],
    );
  }).toList();
}

extension GoRouterExtensions on BuildContext {
  void goToDashboard() => go(Routes.dashboard);
  void goToLogin() => go(Routes.login);
  void goToProfile() => go(Routes.profile);
  Future<void> goBackOrHome() async {
    final popped = await NavigationService.I.safePop(context: this);
    if (!popped) {
      NavigationService.I.goSafe(Routes.dashboard);
    }
  }

  String get currentRoute => GoRouterState.of(this).uri.path;
}
