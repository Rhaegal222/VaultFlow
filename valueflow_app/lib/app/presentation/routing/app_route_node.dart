import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

class AppRouteNode {
  final String path;
  final String name;
  final Widget Function(BuildContext, GoRouterState) builder;
  final List<AppRouteNode> children;

  AppRouteNode({
    required this.path,
    required this.name,
    required this.builder,
    this.children = const [],
  });
}
