// lib/app/app_shell.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/app/presentation/widgets/app_shell_nav_bar.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_item.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_context.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/navigation_bar_style_cubit.dart';
import 'package:vaultflow_app/app/presentation/widgets/debug_access_dialog.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/navigation_bar_style_state.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart'
    as domain;
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:vaultflow_app/app/presentation/routing/app_routes.dart';
import 'package:vaultflow_app/features/debug/presentation/cubit/debug_access_cubit.dart';

import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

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

  // Gesture detection state
  final List<String> _tapSequence = [];
  static const _unlockSequence = [
    AppRoutes.dashboard, // Home
    AppRoutes.dashboard, // Home
    AppRoutes.profile, // Profilo
    AppRoutes.profile, // Profilo
    AppRoutes.dashboard, // Home
    AppRoutes.dashboard, // Home
  ];

  void _onTap(String route) {
    // 1. Always update sequence
    _updateTapSequence(route);

    // 2. Logic for debouncing actual navigation
    final now = DateTime.now();
    if (_lastTapAt != null &&
        now.difference(_lastTapAt!) < const Duration(milliseconds: 400)) {
      // If rapid tap, we still count it for the sequence (above), but skip nav logic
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

  void _updateTapSequence(String route) {
    _tapSequence.add(route);
    if (_tapSequence.length > _unlockSequence.length) {
      _tapSequence.removeAt(0);
    }

    if (_isUnlockSequence()) {
      _showDebugUnlockDialog();
      _tapSequence.clear(); // Reset after successful trigger
    }
  }

  bool _isUnlockSequence() {
    if (_tapSequence.length != _unlockSequence.length) return false;
    for (int i = 0; i < _unlockSequence.length; i++) {
      if (_tapSequence[i] != _unlockSequence[i]) return false;
    }
    return true;
  }

  Future<void> _showDebugUnlockDialog() async {
    final password = await DebugAccessDialog.show(context);

    if (password == 'iKernelPass') {
      GetIt.I<DebugAccessCubit>().unlock();
      GetIt.I<LogMessageUseCase>()
          .warning('Debug Access Unlocked via backdoor 🔓 [$_source]');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(context.l10n.debug_access_success)),
        );
        // Force navigation to debug page as requested
        NavigationService.I.goSafe(AppRoutes.debug);
      }
    } else if (password != null) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(context.l10n.debug_access_denied)),
        );
      }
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

        return Scaffold(
          body: widget.child,
          bottomNavigationBar: (items.isNotEmpty && !shouldHideNavBar)
              ? AppShellNavBar(
                  items: items,
                  currentRoute: currentPath,
                  onTapRoute: _onTap,
                  domainStyle: navStyle,
                )
              : null,
        );
      },
    );
  }
}

