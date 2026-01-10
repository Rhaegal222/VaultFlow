// lib/core/ui/style/colors/colors.dart
import 'package:flutter/material.dart';

class AppPalette {
  final Color seed;
  final Color scaffoldBg;
  final Color surface;
  final Color surfaceContainerLowest;
  final Color surfaceContainerLow;
  final Color surfaceContainerHigh;
  final Color surfaceContainerHighest;
  final Color onSurface;
  final Color primary;
  final Color onPrimary;
  final Color error;
  final Color tertiary;
  final Color onTertiary;
  final Color cursor;
  final Color selection;
  final Color selectionHandle;
  final Color inputHint;
  final Color inputBorder;
  final Color notificationSuccess;

  const AppPalette({
    required this.seed,
    required this.scaffoldBg,
    required this.surface,
    required this.surfaceContainerLowest,
    required this.surfaceContainerLow,
    required this.surfaceContainerHigh,
    required this.surfaceContainerHighest,
    required this.onSurface,
    required this.primary,
    required this.onPrimary,
    required this.error,
    required this.tertiary,
    required this.onTertiary,
    required this.cursor,
    required this.selection,
    required this.selectionHandle,
    required this.inputHint,
    required this.inputBorder,
    required this.notificationSuccess,
  });
}

// ============================================================================
// VaultFlow Design System - Color Tokens
// Extracted from vaultflow_frontend to ensure visual consistency
// ============================================================================

/// Light Mode Palette
/// Based on frontend: bg-slate-50, white surfaces, emerald accents
const lightPalette = AppPalette(
  seed: Color(0xFF10B981), // emerald-500
  scaffoldBg: Color(0xFFF8FAFC), // slate-50
  surface: Color(0xFFFFFFFF), // white
  surfaceContainerLowest: Color(0xFFF8FAFC), // slate-50
  surfaceContainerLow: Color(0xFFF1F5F9), // slate-100
  surfaceContainerHigh: Color(0xFFE2E8F0), // slate-200
  surfaceContainerHighest: Color(0xFFCBD5E1), // slate-300
  onSurface: Color(0xFF0F172A), // slate-900
  primary: Color(0xFF059669), // emerald-600
  onPrimary: Colors.white,
  error: Color(0xFFE11D48), // rose-600
  tertiary: Color(0xFFF59E0B), // amber-500
  onTertiary: Color(0xFF78350F), // amber-900
  cursor: Color(0xFF059669), // emerald-600
  selection: Color(0x4010B981), // emerald-500 @ 25%
  selectionHandle: Color(0xFF059669), // emerald-600
  inputHint: Color(0xFF64748B), // slate-500
  inputBorder: Color(0xFFE2E8F0), // slate-200
  notificationSuccess: Color(0xFF10B981), // emerald-500
);

/// Dark Mode Palette
/// Based on frontend: bg-slate-950, slate-900 surfaces, emerald accents
const darkPalette = AppPalette(
  seed: Color(0xFF10B981), // emerald-500
  scaffoldBg: Color(0xFF020617), // slate-950
  surface: Color(0xFF0F172A), // slate-900
  surfaceContainerLowest: Color(0xFF020617), // slate-950
  surfaceContainerLow: Color(0xFF0F172A), // slate-900
  surfaceContainerHigh: Color(0xFF1E293B), // slate-800
  surfaceContainerHighest: Color(0xFF334155), // slate-700
  onSurface: Color(0xFFFFFFFF), // white
  primary: Color(0xFF34D399), // emerald-400
  onPrimary: Color(0xFF022C22), // emerald-950
  error: Color(0xFFFB7185), // rose-400
  tertiary: Color(0xFFFBBF24), // amber-400
  onTertiary: Color(0xFF78350F), // amber-900
  cursor: Color(0xFF34D399), // emerald-400
  selection: Color(0x4034D399), // emerald-400 @ 25%
  selectionHandle: Color(0xFF34D399), // emerald-400
  inputHint: Color(0xFF94A3B8), // slate-400
  inputBorder: Color(0xFF1E293B), // slate-800
  notificationSuccess: Color(0xFF34D399), // emerald-400
);
