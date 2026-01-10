// lib/common/widgets/theme/colors/vaultflow_colors.dart
// ============================================================================
// VaultFlow Semantic Colors
// Provides easy access to design system colors throughout the app
// ============================================================================

import 'package:flutter/material.dart';

/// VaultFlow Design System - Semantic Color Tokens
/// Use these for consistent styling across all components
class VaultFlowColors {
  VaultFlowColors._();

  // -------------------------------------------------------------------------
  // Primary Accent (Emerald)
  // -------------------------------------------------------------------------
  static const Color emerald50 = Color(0xFFECFDF5);
  static const Color emerald100 = Color(0xFFD1FAE5);
  static const Color emerald200 = Color(0xFFA7F3D0);
  static const Color emerald300 = Color(0xFF6EE7B7);
  static const Color emerald400 = Color(0xFF34D399);
  static const Color emerald500 = Color(0xFF10B981);
  static const Color emerald600 = Color(0xFF059669);
  static const Color emerald700 = Color(0xFF047857);
  static const Color emerald800 = Color(0xFF065F46);
  static const Color emerald900 = Color(0xFF064E3B);

  // -------------------------------------------------------------------------
  // Danger (Rose)
  // -------------------------------------------------------------------------
  static const Color rose50 = Color(0xFFFFF1F2);
  static const Color rose100 = Color(0xFFFFE4E6);
  static const Color rose200 = Color(0xFFFECDD3);
  static const Color rose300 = Color(0xFFFDA4AF);
  static const Color rose400 = Color(0xFFFB7185);
  static const Color rose500 = Color(0xFFF43F5E);
  static const Color rose600 = Color(0xFFE11D48);
  static const Color rose700 = Color(0xFFBE123C);

  // -------------------------------------------------------------------------
  // Warning (Amber)
  // -------------------------------------------------------------------------
  static const Color amber50 = Color(0xFFFFFBEB);
  static const Color amber100 = Color(0xFFFEF3C7);
  static const Color amber200 = Color(0xFFFDE68A);
  static const Color amber300 = Color(0xFFFCD34D);
  static const Color amber400 = Color(0xFFFBBF24);
  static const Color amber500 = Color(0xFFF59E0B);
  static const Color amber600 = Color(0xFFD97706);

  // -------------------------------------------------------------------------
  // Info (Blue)
  // -------------------------------------------------------------------------
  static const Color blue50 = Color(0xFFEFF6FF);
  static const Color blue100 = Color(0xFFDBEAFE);
  static const Color blue200 = Color(0xFFBFDBFE);
  static const Color blue300 = Color(0xFF93C5FD);
  static const Color blue400 = Color(0xFF60A5FA);
  static const Color blue500 = Color(0xFF3B82F6);
  static const Color blue600 = Color(0xFF2563EB);

  // -------------------------------------------------------------------------
  // Neutral (Slate)
  // -------------------------------------------------------------------------
  static const Color slate50 = Color(0xFFF8FAFC);
  static const Color slate100 = Color(0xFFF1F5F9);
  static const Color slate200 = Color(0xFFE2E8F0);
  static const Color slate300 = Color(0xFFCBD5E1);
  static const Color slate400 = Color(0xFF94A3B8);
  static const Color slate500 = Color(0xFF64748B);
  static const Color slate600 = Color(0xFF475569);
  static const Color slate700 = Color(0xFF334155);
  static const Color slate800 = Color(0xFF1E293B);
  static const Color slate900 = Color(0xFF0F172A);
  static const Color slate950 = Color(0xFF020617);

  // -------------------------------------------------------------------------
  // Semantic Helpers
  // -------------------------------------------------------------------------

  /// Get primary accent color based on brightness
  static Color primary(BuildContext context) {
    return Theme.of(context).brightness == Brightness.dark
        ? emerald400
        : emerald600;
  }

  /// Get danger color based on brightness
  static Color danger(BuildContext context) {
    return Theme.of(context).brightness == Brightness.dark ? rose400 : rose600;
  }

  /// Get warning color based on brightness
  static Color warning(BuildContext context) {
    return Theme.of(context).brightness == Brightness.dark
        ? amber400
        : amber500;
  }

  /// Get info color based on brightness
  static Color info(BuildContext context) {
    return Theme.of(context).brightness == Brightness.dark ? blue400 : blue600;
  }

  /// Get surface border color based on brightness
  static Color border(BuildContext context) {
    return Theme.of(context).brightness == Brightness.dark
        ? slate800
        : slate200;
  }

  /// Get muted text color based on brightness
  static Color textMuted(BuildContext context) {
    return Theme.of(context).brightness == Brightness.dark
        ? slate400
        : slate500;
  }

  /// Get card background based on brightness
  static Color cardBackground(BuildContext context) {
    return Theme.of(context).brightness == Brightness.dark
        ? slate900
        : Colors.white;
  }
}
