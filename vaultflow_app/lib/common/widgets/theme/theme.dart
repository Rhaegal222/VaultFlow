// lib/common/theme/theme.dart

import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/colors.dart';
import 'package:vaultflow_app/core/fonts/font_config.dart';

import 'package:vaultflow_app/common/widgets/theme/typography_extension.dart';

ThemeData buildLightTheme({String? fontFamily}) => _buildFromPalette(
    lightPalette, Brightness.light, fontFamily ?? FontConfig.defaultFont);

ThemeData buildDarkTheme({String? fontFamily}) => _buildFromPalette(
    darkPalette, Brightness.dark, fontFamily ?? FontConfig.defaultFont);

ThemeData _buildFromPalette(
    AppPalette p, Brightness brightness, String fontFamily) {
  final cs =
      ColorScheme.fromSeed(seedColor: p.seed, brightness: brightness).copyWith(
    primary: p.primary,
    onPrimary: p.onPrimary,
    surface: p.surface,
    onSurface: p.onSurface,
    error: p.error,
    tertiary: p.tertiary,
    onTertiary: p.onTertiary,
    surfaceContainerLowest: p.surfaceContainerLowest,
    surfaceContainerLow: p.surfaceContainerLow,
    surfaceContainerHigh: p.surfaceContainerHigh,
    surfaceContainerHighest: p.surfaceContainerHighest,
  );

  final baseTheme = brightness == Brightness.light
      ? ThemeData.light().textTheme
      : ThemeData.dark().textTheme;

  // Applies the selected font family to all text styles
  TextStyle _applyFont(TextStyle? base) =>
      (base ?? const TextStyle()).copyWith(fontFamily: fontFamily);

  final textTheme = baseTheme
      .copyWith(
        // All text styles use the selected font
        displayLarge: _applyFont(baseTheme.displayLarge),
        displayMedium: _applyFont(baseTheme.displayMedium),
        displaySmall: _applyFont(baseTheme.displaySmall),
        headlineLarge: _applyFont(baseTheme.headlineLarge),
        headlineMedium: _applyFont(baseTheme.headlineMedium),
        headlineSmall: _applyFont(baseTheme.headlineSmall),
        titleLarge: _applyFont(baseTheme.titleLarge),
        titleMedium: _applyFont(baseTheme.titleMedium),
        titleSmall: _applyFont(baseTheme.titleSmall),
        bodyLarge: _applyFont(baseTheme.bodyLarge),
        bodyMedium: _applyFont(baseTheme.bodyMedium),
        bodySmall: _applyFont(baseTheme.bodySmall),
        labelLarge: _applyFont(baseTheme.labelLarge),
        labelMedium: _applyFont(baseTheme.labelMedium),
        labelSmall: _applyFont(baseTheme.labelSmall),
      )
      .apply(
        bodyColor: cs.onSurfaceVariant,
        displayColor: cs.onSurfaceVariant,
      );

  return ThemeData(
    brightness: brightness,
    useMaterial3: true,
    scaffoldBackgroundColor: p.scaffoldBg,
    colorScheme: cs,
    textTheme: textTheme,
    extensions: [
      brightness == Brightness.light
          ? TypographyExtension.light()
          : TypographyExtension.dark(),
    ],
    listTileTheme: ListTileThemeData(
      horizontalTitleGap: 12.0,
      minLeadingWidth: 30.0,
      titleTextStyle: textTheme.bodyLarge!.copyWith(
        fontSize: 18,
        height: 1.0,
        color: cs.onSurfaceVariant,
      ),
      iconColor: cs.onSurfaceVariant,
    ),
    textSelectionTheme: TextSelectionThemeData(
      cursorColor: p.cursor,
      selectionColor: p.selection,
      selectionHandleColor: p.selectionHandle,
    ),
    // VaultFlow Design: Buttons with rounded-xl, color shadow
    elevatedButtonTheme: ElevatedButtonThemeData(
      style: ElevatedButton.styleFrom(
        backgroundColor: p.primary,
        foregroundColor: p.onPrimary,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12), // rounded-xl
        ),
        elevation: 2,
        shadowColor: p.primary.withValues(alpha: 0.3),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        textStyle: const TextStyle(fontWeight: FontWeight.bold),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(
        foregroundColor: cs.primary,
        textStyle: const TextStyle(fontSize: 16),
        padding: EdgeInsets.zero,
        minimumSize: const Size(0, 0),
        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
      ),
    ),
    inputDecorationTheme: _buildInput(cs, brightness, p),
    // VaultFlow Design: Cards with rounded-2xl, subtle shadows, border-based
    cardTheme: CardThemeData(
      color: cs.surface,
      elevation: 0, // Frontend uses border, not shadow
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16), // rounded-2xl
        side: BorderSide(
          color: brightness == Brightness.light
              ? const Color(0xFFE2E8F0) // slate-200
              : const Color(0xFF1E293B), // slate-800
          width: 1,
        ),
      ),
      margin: EdgeInsets.zero,
    ),
    pageTransitionsTheme: const PageTransitionsTheme(
      builders: {
        TargetPlatform.android: CupertinoPageTransitionsBuilder(),
        TargetPlatform.iOS: CupertinoPageTransitionsBuilder(),
        TargetPlatform.linux: FadeUpwardsPageTransitionsBuilder(),
        TargetPlatform.macOS: FadeUpwardsPageTransitionsBuilder(),
        TargetPlatform.windows: FadeUpwardsPageTransitionsBuilder(),
        TargetPlatform.fuchsia: FadeUpwardsPageTransitionsBuilder(),
      },
    ),
  );
}

InputDecorationTheme _buildInput(
    ColorScheme cs, Brightness brightness, AppPalette p) {
  return InputDecorationTheme(
    filled: true,
    fillColor: Colors.transparent,
    contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
    hintStyle: TextStyle(color: p.inputHint, fontSize: 14),
    prefixIconColor: p.inputHint,
    suffixIconColor: p.inputHint,
    labelStyle: TextStyle(color: p.inputHint),
    // VaultFlow Design: Inputs with rounded-xl borders
    border: OutlineInputBorder(
      borderRadius: BorderRadius.circular(12), // rounded-xl
      borderSide: BorderSide(color: p.inputBorder),
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: BorderSide(color: p.inputBorder),
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: BorderSide(color: cs.primary, width: 2),
    ),
    errorBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: BorderSide(color: cs.error),
    ),
  );
}
