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

const lightPalette = AppPalette(
  seed: Colors.green,
  scaffoldBg: Color.fromARGB(255, 250, 255, 250),
  surface: Color.fromARGB(252, 255, 255, 255),
  surfaceContainerLowest: Color.fromARGB(255, 250, 255, 250),
  surfaceContainerLow: Color.fromARGB(255, 249, 249, 249),
  surfaceContainerHigh: Color.fromARGB(255, 242, 242, 242),
  surfaceContainerHighest: Color.fromARGB(255, 235, 235, 235),
  onSurface: Color.fromARGB(255, 28, 28, 28),
  primary: Colors.green,
  onPrimary: Colors.white,
  error: Colors.redAccent,
  tertiary: Color(0xFFFFB74D),
  onTertiary: Color.fromARGB(255, 250, 138, 46),
  cursor: Color(0xFF2E7D32),
  selection: Color(0x662E7D32),
  selectionHandle: Color(0xFF2E7D32),
  inputHint: Color(0xFF8E8E8E),
  inputBorder: Color(0xFFDBDBDB),
  notificationSuccess: Color(0xFF4CAF50),
);

const darkPalette = AppPalette(
  seed: Colors.green,
  scaffoldBg: Color.fromARGB(255, 14, 14, 14),
  surface: Color.fromARGB(255, 0, 0, 0),
  surfaceContainerLowest: Color.fromARGB(255, 12, 12, 12),
  surfaceContainerLow: Color.fromARGB(255, 24, 24, 24),
  surfaceContainerHigh: Color.fromARGB(255, 48, 48, 48),
  surfaceContainerHighest: Color.fromARGB(255, 60, 60, 60),
  onSurface: Color.fromARGB(255, 253, 253, 253),
  primary: Colors.green,
  onPrimary: Colors.white,
  error: Colors.redAccent,
  tertiary: Color(0xFFFFB74D),
  onTertiary: Color(0xFFEF6C00),
  cursor: Color(0xFF00E676),
  selection: Color(0x6600E676),
  selectionHandle: Color(0xFF00E676),
  inputHint: Color(0xFF8E8E8E),
  inputBorder: Color(0xFF3A3A3A),
  notificationSuccess: Color(0xFF00E676),
);
