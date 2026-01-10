import 'package:flutter/material.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart';
import 'package:vaultflow_app/features/timestamp/presentation/notifiers/button_style_notifier.dart';

/// Centralized configuration for default app customizations.
class AppDefaults {
  // Theme (Clay)
  static const double clayIntensity = 0.16;
  static const double clayBorderRadius = 20.0;
  static const double clayBorderWidth = 1.0;

  // Navigation Bar
  static const NavigationBarStyle navigationBarStyle =
      NavigationBarStyle.attached;

  // Language
  static const Locale locale = Locale('it');

  // Timestamp Button
  static const ButtonInteraction timestampInteraction = ButtonInteraction.press;
}

