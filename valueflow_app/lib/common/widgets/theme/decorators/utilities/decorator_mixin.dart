import 'package:flutter/material.dart';

mixin DecoratorMixin {
  double get intensity => 0.7;
  double get borderRadius => 16.0;

  Color getAdaptiveColor(
    ThemeData theme,
    Color lightColor,
    Color darkColor,
  ) {
    return theme.brightness == Brightness.dark ? darkColor : lightColor;
  }

  double scaleWithIntensity(double baseValue, double maxValue) {
    return baseValue + ((maxValue - baseValue) * intensity);
  }
}
