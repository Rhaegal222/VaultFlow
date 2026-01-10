import 'dart:async';
import 'package:flutter/material.dart';
import 'package:vaultflow_app/app/presentation/pages/app.dart';
import 'package:vaultflow_app/app/bootstrap/app_initializer.dart';
import 'package:vaultflow_app/app/presentation/routing/app_router.dart';

/// Bootstraps the application.
class Bootstrap {
  /// Initializes the app and returns the root widget.
  static Future<Widget> run() async {
    // 1. Run App Initializer (Global configuration, DI, etc.)
    await AppInitializer.bootstrap();

    // 3. Create Router
    final appRouter = AppRouter();
    final router = appRouter.createRouter();

    // 4. Return the App Root
    return App(router: router);
  }
}

