import 'package:flutter/material.dart';

class DecoratorUtils {
  // Color utilities
  static Color blend(Color base, Color overlay, double opacity) {
    return Color.alphaBlend(overlay.withValues(alpha: opacity), base);
  }

  static Color adjustBrightness(Color color, double factor) {
    final hsl = HSLColor.fromColor(color);
    return hsl
        .withLightness((hsl.lightness * factor).clamp(0.0, 1.0))
        .toColor();
  }

  static Color adjustSaturation(Color color, double factor) {
    final hsl = HSLColor.fromColor(color);
    return hsl
        .withSaturation((hsl.saturation * factor).clamp(0.0, 1.0))
        .toColor();
  }

  // Animation utilities
  static AnimationController createController({
    required TickerProvider vsync,
    Duration duration = const Duration(milliseconds: 300),
    bool autoStart = false,
  }) {
    final controller = AnimationController(duration: duration, vsync: vsync);
    if (autoStart) controller.forward();
    return controller;
  }

  static Animation<T> createTween<T>({
    required T begin,
    required T end,
    required AnimationController controller,
    Curve curve = Curves.easeInOut,
  }) {
    return Tween<T>(
      begin: begin,
      end: end,
    ).animate(CurvedAnimation(parent: controller, curve: curve));
  }

  // Shadow utilities
  static List<BoxShadow> createNeumorphicShadows({
    required Color lightColor,
    required Color darkColor,
    required double distance,
    required double blur,
    bool inset = false,
  }) {
    return [
      BoxShadow(
        color: lightColor,
        offset: Offset(-distance, -distance),
        blurRadius: blur,
      ),
      BoxShadow(
        color: darkColor,
        offset: Offset(distance, distance),
        blurRadius: blur,
      ),
    ];
  }

  static BoxShadow createElevationShadow({
    required int elevation,
    Color color = Colors.black,
    double opacity = 0.2,
  }) {
    return BoxShadow(
      color: color.withValues(alpha: opacity),
      blurRadius: elevation * 2.0,
      offset: Offset(0, elevation * 1.0),
      spreadRadius: -1,
    );
  }

  // Performance utilities
  static Widget optimizedBuilder({
    required Widget child,
    bool repaintBoundary = true,
    bool automaticKeepAlive = false,
  }) {
    Widget result = child;

    if (repaintBoundary) {
      result = RepaintBoundary(child: result);
    }

    if (automaticKeepAlive) {
      result = AutomaticKeepAliveClientMixin as Widget;
    }

    return result;
  }

  // Theme utilities
  static bool isDarkMode(ThemeData theme) {
    return theme.brightness == Brightness.dark;
  }

  static ColorScheme getColorScheme(ThemeData theme) {
    return theme.colorScheme;
  }

  static Color getAdaptiveColor(
    ThemeData theme,
    Color lightColor,
    Color darkColor,
  ) {
    return isDarkMode(theme) ? darkColor : lightColor;
  }
}
