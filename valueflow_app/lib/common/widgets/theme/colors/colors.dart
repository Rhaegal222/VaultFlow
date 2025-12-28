// lib/core/ui/style/colors/colors.dart
// VaultFlow Color Palette - Emerald/Slate theme matching web frontend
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

// VaultFlow Light Theme - Slate background, Emerald accent
const lightPalette = AppPalette(
  seed: Color(0xFF10B981), // Emerald-500
  scaffoldBg: Color(0xFFF8FAFC), // Slate-50
  surface: Color(0xFFFFFFFF), // White
  surfaceContainerLowest: Color(0xFFF8FAFC), // Slate-50
  surfaceContainerLow: Color(0xFFF1F5F9), // Slate-100
  surfaceContainerHigh: Color(0xFFE2E8F0), // Slate-200
  surfaceContainerHighest: Color(0xFFCBD5E1), // Slate-300
  onSurface: Color(0xFF0F172A), // Slate-900
  primary: Color(0xFF10B981), // Emerald-500
  onPrimary: Colors.white,
  error: Color(0xFFF43F5E), // Rose-500
  tertiary: Color(0xFF06B6D4), // Cyan-500
  onTertiary: Colors.white,
  cursor: Color(0xFF10B981), // Emerald-500
  selection: Color(0x4010B981), // Emerald-500/25
  selectionHandle: Color(0xFF10B981), // Emerald-500
  inputHint: Color(0xFF94A3B8), // Slate-400
  inputBorder: Color(0xFFE2E8F0), // Slate-200
  notificationSuccess: Color(0xFF10B981), // Emerald-500
);

// VaultFlow Dark Theme - Slate-950 background, Emerald accent
const darkPalette = AppPalette(
  seed: Color(0xFF10B981), // Emerald-500
  scaffoldBg: Color(0xFF020617), // Slate-950
  surface: Color(0xFF0F172A), // Slate-900
  surfaceContainerLowest: Color(0xFF020617), // Slate-950
  surfaceContainerLow: Color(0xFF0F172A), // Slate-900
  surfaceContainerHigh: Color(0xFF1E293B), // Slate-800
  surfaceContainerHighest: Color(0xFF334155), // Slate-700
  onSurface: Color(0xFFF8FAFC), // Slate-50
  primary: Color(0xFF10B981), // Emerald-500
  onPrimary: Colors.white,
  error: Color(0xFFF43F5E), // Rose-500
  tertiary: Color(0xFF06B6D4), // Cyan-500
  onTertiary: Colors.white,
  cursor: Color(0xFF10B981), // Emerald-500
  selection: Color(0x4010B981), // Emerald-500/25
  selectionHandle: Color(0xFF10B981), // Emerald-500
  inputHint: Color(0xFF94A3B8), // Slate-400
  inputBorder: Color(0xFF334155), // Slate-700
  notificationSuccess: Color(0xFF10B981), // Emerald-500
);
