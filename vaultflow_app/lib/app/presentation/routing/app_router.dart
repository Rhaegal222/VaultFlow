import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/constants/app_permissions.dart';
import 'package:vaultflow_app/features/debug/presentation/cubit/debug_access_cubit.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_shell.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_context.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_manifest.g.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_context.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_engine.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_item.dart';
import 'package:vaultflow_app/app/presentation/routing/app_routes.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/app_shell_user_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart'
    show UserProfileLoaded, UserProfileLoading, UserProfileState;
import 'package:vaultflow_app/features/profile/presentation/cubit/navigation_bar_style_cubit.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:vaultflow_app/core/utils/stream_listenable.dart';
import 'package:vaultflow_app/core/routing/observers/analytics_route_observer.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/auth/domain/entities/policy.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class AppRouter {
  /// Creates and configures the app's [GoRouter].
  /// - Observes `SystemHealthCubit` and `UserProfileCubit` to react to changes.
  GoRouter createRouter() {
    final all = Routes.goRoutes;

    // Roots that live inside the Shell (bottom navigation)
    const shellRoots = {'/dashboard', '/company', '/profile', '/debug'};
    final shellChildren = <RouteBase>[];
    final otherTopLevel = <RouteBase>[];

    for (final r in all) {
      if (r is GoRoute && shellRoots.contains(r.path)) {
        shellChildren.add(r);
      } else {
        otherTopLevel.add(r);
      }
    }

    // Builds the navigation context (route tree) for AppShell
    final navCtx = NavigationContext()..buildHierarchy(Routes.routeTree);

    final router = GoRouter(
      navigatorKey: NavigationService.navigatorKey,
      initialLocation: Routes.loading,
      // Keep refreshListenable to *trigger* the redirect
      refreshListenable: Listenable.merge([
        StreamListenable(GetIt.I<SystemHealthCubit>().stream),
        StreamListenable(GetIt.I<UserProfileCubit>().stream),
        StreamListenable(GetIt.I<DebugAccessCubit>().stream),
      ]),
      observers: [
        AnalyticsRouteObserver(),
      ],
      routes: <RouteBase>[
        ShellRoute(
          // Ensure the AppShell path is correct
          builder: (context, state, child) => BlocProvider(
            create: (context) =>
                GetIt.I<NavigationBarStyleCubit>()..loadStyle(),
            child: BlocBuilder<AppShellUserCubit, UserProfileState>(
              builder: (context, userState) {
                // Build tabs dynamically based on permissions
                final tabs = <NavBarItem>[];

                // User might not be loaded yet
                final user =
                    userState is UserProfileLoaded ? userState.user : null;

                if (user != null) {
                  // Home
                  tabs.add(
                    NavBarItem(
                      icon: PhosphorIcons.house(PhosphorIconsStyle.light),
                      activeIcon: PhosphorIcons.house(PhosphorIconsStyle.fill),
                      label: context.l10n.common_home,
                      route: AppRoutes.dashboard,
                    ),
                  );
                  // Azienda
                  if (PermissionPolicy(AppPermissions.menu.readAzienda)
                      .check(user)) {
                    tabs.add(
                      NavBarItem(
                        icon: PhosphorIcons.briefcase(PhosphorIconsStyle.light),
                        activeIcon:
                            PhosphorIcons.briefcase(PhosphorIconsStyle.fill),
                        label: context.l10n.company_title,
                        route: AppRoutes.company,
                      ),
                    );
                  }

                  // Profilo (Always visible)
                  tabs.add(
                    NavBarItem(
                      icon: PhosphorIcons.user(PhosphorIconsStyle.light),
                      activeIcon: PhosphorIcons.user(PhosphorIconsStyle.fill),
                      label: context.l10n.common_profile,
                      route: AppRoutes.profile,
                    ),
                  );

                  // Debug
                  if (PermissionPolicy(AppPermissions.debug.read).check(user)) {
                    tabs.add(
                      NavBarItem(
                        icon: PhosphorIcons.bug(PhosphorIconsStyle.light),
                        activeIcon: PhosphorIcons.bug(PhosphorIconsStyle.fill),
                        label: context.l10n.debug_title,
                        route: AppRoutes.debug,
                      ),
                    );
                  }
                } else {
                  // Fallback tabs if user not loaded (or handle differently)
                  tabs.add(
                    NavBarItem(
                      icon: PhosphorIcons.user(PhosphorIconsStyle.light),
                      activeIcon: PhosphorIcons.user(PhosphorIconsStyle.fill),
                      label: context.l10n.common_profile,
                      route: AppRoutes.profile,
                    ),
                  );
                }

                return AppShell(
                  navCtx: navCtx,
                  tabs: tabs,
                  currentRoute: state.uri.path,
                  child: child,
                );
              },
            ),
          ),
          routes: [
            ...shellChildren,
          ],
        ),
        ...otherTopLevel,
      ],

      /// Centralized and idempotent redirect
      redirect: (context, state) {
        final userCubit = GetIt.I<UserProfileCubit>();
        final healthCubit = GetIt.I<SystemHealthCubit>();

        final userState = userCubit.state;
        // Use AuthRepository as the source of truth for auth status
        // UserProfileCubit might be loading (e.g. during refresh), but that doesn't mean we are logged out.
        final authRepo = GetIt.I<AuthRepository>();
        final loggedIn = authRepo.currentUser != null;
        final busy = userState is UserProfileLoading;

        final issue = healthCubit.currentIssue;

        final subloc = state.uri.toString();
        final atError = subloc.startsWith('/error');

        // 1) System errors (uses 'issue' read now)
        if (issue != null) {
          final errRoute = errorRouteFor(issue);
          // If there is a specific error route and we are not already there, go there
          if (errRoute != null &&
              errRoute.isNotEmpty &&
              !subloc.startsWith(errRoute)) {
            return errRoute;
          }
          // If we are already on the correct error route, do nothing
          if (errRoute == subloc) return null;
          // If there is no specific route or we are on another route,
          // do not force a redirect (might be non-blocking error)
          // You could add a generic fallback here if needed
        }

        // 2) If on an error-page and the issue is RESOLVED (uses 'issue' read now)
        // CRITICAL FIX: Do not auto-resolve if we are in manual offline mode.
        // In manual offline mode, health checks are skipped so 'issue' is null,
        // but we want to stay on the offline page until the user explicitly disables it.
        if (atError && issue == null && !healthCubit.isManualOffline) {
          final back = NavigationService.I.lastGoodRoute;
          // Go back to the last valid route or home as fallback
          final target = (back.isEmpty || back.startsWith('/error'))
              ? Routes.dashboard
              : back;
          // Avoid loop if lastGoodRoute was the same error route (unlikely but safe)
          return target != subloc ? target : Routes.dashboard;
        }

        // 3) Splash/loading (uses 'busy' and 'loggedIn' read now)
        if (subloc == Routes.loading) {
          // Stay on loading only if authentication is actively in progress
          if (busy) return null;
          // Otherwise, go to login or home based on state
          final target = loggedIn ? Routes.dashboard : Routes.login;
          // Execute redirect only if destination is different
          return target != subloc ? target : null;
        }

        // 4) Declarative guards (uses 'loggedIn' and 'permissions' read now)
        final specs = guardSpecsForPath(subloc);
        if (specs != null) {
          // Build context with fresh data
          final gctx = GuardContext(
            loggedIn: loggedIn,
            permissions: userState is UserProfileLoaded
                ? userState.user.permissions.toSet()
                : const {},
            systemIssueCode: issue,
            isOnErrorPage: atError,
            lastGoodRoute: NavigationService.I.lastGoodRoute,
            currentPath: subloc,
            isDebugUnlocked: GetIt.I<DebugAccessCubit>().state,
          );

          // Evaluate guards
          final guardRedirect = GuardEngine().evaluate(
            specs: specs,
            context: gctx,
            routePath: subloc,
          );

          // If a guard denies access, apply the suggested redirect
          if (guardRedirect != null &&
              guardRedirect.isNotEmpty &&
              guardRedirect != subloc) {
            return guardRedirect;
          }
          // If guards allow, execution continues (no redirect here)
        } else {
          final atLoginTree =
              subloc == Routes.login || subloc.startsWith('${Routes.login}/');

          // If user is NOT logged in AND NOT going to a login page -> go to login
          if (!loggedIn && !atLoginTree) {
            return Routes.login;
          }
          // If user IS logged in AND trying to go to a login page -> go to home
          if (loggedIn && atLoginTree) {
            return Routes.dashboard;
          }
        }
        return null;
      },
    );

    NavigationService.I.attach(router);

    return router;
  }
}

