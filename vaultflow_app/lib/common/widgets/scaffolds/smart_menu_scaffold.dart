import 'package:flutter/material.dart';
import 'package:flutter/scheduler.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/features/auth/domain/entities/policy.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/app_shell_user_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';

/// Defines an action item in a smart menu.
class MenuAction {
  final String label;
  final IconData icon;
  final String? route;
  final VoidCallback? onTap;
  final String? subtitle;
  final Color? color;
  final Policy? policy;

  const MenuAction({
    required this.label,
    required this.icon,
    this.route,
    this.onTap,
    this.subtitle,
    this.color,
    this.policy,
  }) : assert(route != null || onTap != null,
            'Either route or onTap must be provided');
}

/// A scaffold that automatically handles permission-based visibility of menu items.
///
/// If only one action is visible for the current user, it automatically
/// navigates to that action, skipping the menu screen.
class SmartMenuScaffold extends StatefulWidget {
  final String? title;
  final List<List<MenuAction>> groups;
  final List<List<Widget>>? header;
  final List<List<Widget>>? footer;
  final Widget Function(Widget)? errorListener;
  final bool collapseHeaderOnScroll;

  const SmartMenuScaffold({
    super.key,
    this.title,
    required this.groups,
    this.header,
    this.footer,
    this.errorListener,
    this.collapseHeaderOnScroll = false,
  });

  @override
  State<SmartMenuScaffold> createState() => _SmartMenuScaffoldState();
}

class _SmartMenuScaffoldState extends State<SmartMenuScaffold> {
  bool _hasRedirected = false;

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<AppShellUserCubit, UserProfileState>(
      builder: (context, state) {
        if (state is! UserProfileLoaded) {
          return const Scaffold(
            body: Center(child: CircularProgressIndicator()),
          );
        }

        // Flatten groups to find all visible actions
        final visibleActions = <MenuAction>[];
        final visibleGroups = <List<MenuAction>>[];

        for (final group in widget.groups) {
          final groupVisibleActions = <MenuAction>[];
          for (final action in group) {
            if (action.policy == null || action.policy!.check(state.user)) {
              visibleActions.add(action);
              groupVisibleActions.add(action);
            }
          }
          if (groupVisibleActions.isNotEmpty) {
            visibleGroups.add(groupVisibleActions);
          }
        }

        // If only one action is visible, redirect immediately
        if (visibleActions.length == 1 && !_hasRedirected) {
          final action = visibleActions.first;
          _hasRedirected = true;

          SchedulerBinding.instance.addPostFrameCallback((_) {
            if (action.route != null) {
              NavigationService.I.replaceSafe(
                action.route!,
                extra: {'hideBackButton': true},
              );
            } else {
              action.onTap?.call();
            }
          });
          return const Scaffold(
            body: Center(child: CircularProgressIndicator()),
          );
        }

        // Reset redirection flag if we are showing the menu (e.g. came back)
        if (visibleActions.length != 1) {
          _hasRedirected = false;
        }

        // Otherwise, render the tiled page
        return TiledPageScaffold(
          title: widget.title,
          header: widget.header,
          footer: widget.footer,
          errorListener: widget.errorListener,
          collapseHeaderOnScroll: widget.collapseHeaderOnScroll,
          groups: visibleGroups.map((group) {
            return group.map((action) {
              return NavigationControl(
                label: action.label,
                subtitle: action.subtitle,
                icon: action.icon,
                color: action.color,
                onTap: () {
                  if (action.route != null) {
                    NavigationService.I.goSafe(action.route!);
                  } else {
                    action.onTap?.call();
                  }
                },
              );
            }).toList();
          }).toList(),
        );
      },
    );
  }
}

