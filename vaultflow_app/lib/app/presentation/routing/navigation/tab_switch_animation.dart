import 'package:flutter/material.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart'
    as app_routes;

enum TabSwitchDirection { left, right, none }

TabSwitchDirection calcFinalDirection({
  required String previousRoute,
  required String currentRoute,
  required int previousLevel,
  required int currentLevel,
  required List<String> visibleTabRoutes,
}) {
  if (previousLevel < currentLevel) return TabSwitchDirection.right;
  if (previousLevel > currentLevel) return TabSwitchDirection.left;

  final prevIndex = visibleTabRoutes.indexOf(previousRoute);
  final currIndex = visibleTabRoutes.indexOf(currentRoute);

  if (currentRoute == app_routes.Routes.dashboard && prevIndex > currIndex) {
    return TabSwitchDirection.left;
  }
  if (previousRoute == app_routes.Routes.dashboard && currIndex > prevIndex) {
    return TabSwitchDirection.right;
  }

  if (prevIndex < currIndex) return TabSwitchDirection.right;
  if (prevIndex > currIndex) return TabSwitchDirection.left;
  return TabSwitchDirection.none;
}

class TabSwitcher extends StatelessWidget {
  final Widget child;
  final TabSwitchDirection direction;
  final String uniqueKey; // AGGIUNTO
  final Duration duration;

  const TabSwitcher({
    required this.child,
    required this.direction,
    required this.uniqueKey,
    this.duration = const Duration(milliseconds: 300),
    super.key,
  });

  @override
  Widget build(BuildContext context) {
    final dx = direction == TabSwitchDirection.left
        ? -1.0
        : direction == TabSwitchDirection.right
            ? 1.0
            : 0.0;

    return AnimatedSwitcher(
      duration: duration,
      transitionBuilder: (child, animation) {
        return SlideTransition(
          position: Tween<Offset>(
            begin: Offset(dx, 0),
            end: Offset.zero,
          ).animate(animation),
          child: child,
        );
      },
      child: Container(
        key: ValueKey(uniqueKey),
        child: child,
      ),
    );
  }
}

