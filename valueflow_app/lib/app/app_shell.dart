// lib/app/app_shell.dart
import 'package:flutter/material.dart';
import 'dart:math' as math;
import 'package:vaultflow/common/widgets/navigation_bars/nav_bar_item.dart';
import 'package:vaultflow/common/widgets/navigation_bars/nav_bar_style.dart';
import 'package:vaultflow/common/widgets/navigation_bars/skins/attached_nav_bar.dart';
import 'package:vaultflow/app/routing/navigation/navigation_context.dart';
import 'package:vaultflow/app/routing/navigation/navigation_service.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow/features/profile/presentation/cubit/navigation_bar_style_cubit.dart';
import 'package:vaultflow/common/widgets/navigation_bars/skins/rounded_nav_bar.dart';
import 'package:vaultflow/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow/features/profile/presentation/cubit/navigation_bar_style_state.dart';
import 'package:vaultflow/features/profile/domain/entities/navigation_bar_style.dart'
    as domain;
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow/app/routing/generated/routing_tree.g.dart';
import 'package:vaultflow/features/system_health/presentation/cubit/system_health_cubit.dart';

class AppShell extends StatefulWidget {
  final Widget child;
  final NavigationContext navCtx;
  final List<NavBarItem> tabs;

  const AppShell({
    super.key,
    required this.child,
    required this.navCtx,
    required this.tabs,
    this.currentRoute,
  });

  final String? currentRoute;

  @override
  State<AppShell> createState() => _AppShellState();
}

class _AppShellState extends State<AppShell> {
  static const String _source = 'AppShell';

  late NavigationContext navCtx;
  DateTime? _lastTapAt;

  @override
  void initState() {
    super.initState();
    navCtx = widget.navCtx;
    GetIt.I<LogMessageUseCase>().info('AppShell initialized [$_source] ✅');
    WidgetsBinding.instance.addPostFrameCallback((_) {
      GetIt.I<SystemHealthCubit>().checkHealth();
    });
  }

  @override
  void didUpdateWidget(covariant AppShell oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (!identical(oldWidget.navCtx, widget.navCtx)) {
      navCtx = widget.navCtx;
    }
  }

  void _onTap(String route) {
    final now = DateTime.now();
    if (_lastTapAt != null &&
        now.difference(_lastTapAt!) < const Duration(milliseconds: 400)) {
      return;
    }
    _lastTapAt = now;

    try {
      NavigationService.I.goSafe(route);
    } on StateError {
      GetIt.I<LogMessageUseCase>()
          .warning('Navigation to non-existent route: $route [$_source] ⚠️');
    }
  }

  NavBarStyle _mapDomainStyle(domain.NavigationBarStyle style) {
    switch (style) {
      case domain.NavigationBarStyle.standard:
        return NavBarStyle.standard;
      case domain.NavigationBarStyle.rounded:
        return NavBarStyle.pill;
      case domain.NavigationBarStyle.dot:
        return NavBarStyle.pillWithDot;
      case domain.NavigationBarStyle.attached:
        return NavBarStyle.attached;
    }
  }

  @override
  Widget build(BuildContext context) {
    final currentPath = widget.currentRoute ?? NavigationService.I.currentPath;

    // Use configured tabs
    final items = widget.tabs;

    // Hide navbar for specific routes
    final hideNavBarRoutes = {
      Routes.dashboardDesktopAuthorizationQr,
      Routes.dashboardLoginDesktopQr,
    };

    final shouldHideNavBar =
        hideNavBarRoutes.any((route) => currentPath.startsWith(route));

    return BlocBuilder<NavigationBarStyleCubit, NavigationBarStyleState>(
      builder: (context, state) {
        // Default to rounded if loading or error
        final navStyle = state is NavigationBarStyleLoaded
            ? state.style
            : domain.NavigationBarStyle.rounded;

        final mappedStyle = _mapDomainStyle(navStyle);

        // Determine margin based on domain style
        // Attached style has zero margins for squared, edge-to-edge appearance
        final safeBottom = MediaQuery.of(context).padding.bottom;
        // Use the larger of 16 or safeBottom to ensure:
        // 1. On iPhone X+: We use safeBottom (approx 34), avoiding extra 16px gap (total 34 vs 50).
        // 2. On Old Android: We use 16 (since safeBottom is 0), preserving floating look.
        final bottomMargin = math.max(16.0, safeBottom);

        final margin = navStyle == domain.NavigationBarStyle.attached
            ? EdgeInsets.zero
            : EdgeInsets.only(bottom: bottomMargin, left: 16, right: 16);

        return Scaffold(
          body: widget.child,
          bottomNavigationBar: (items.isNotEmpty && !shouldHideNavBar)
              ? _buildNavBar(items, currentPath, mappedStyle, margin)
              : null,
        );
      },
    );
  }

  Widget _buildNavBar(List<NavBarItem> items, String currentPath,
      NavBarStyle style, EdgeInsets margin) {
    // Use AttachedNavBar for attached style
    if (style == NavBarStyle.attached) {
      return AttachedNavBar(
        items: items,
        currentRoute: currentPath,
        onTapRoute: _onTap,
        margin: margin,
        style: style,
      );
    }

    return RoundedNavBar(
      items: items,
      currentRoute: currentPath,
      onTapRoute: _onTap,
      margin: margin,
      style: style,
    );
  }
}
