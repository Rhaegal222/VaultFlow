// lib/common/style/decorators/presets/icon_registry.dart
import 'package:flutter/material.dart';

enum DecoratorIcon {
  blurOn,
  blurCircular,
  circle,
  radio,
  texture,
  gradient,
  grain,
  layers,
}

const _iconMap = <DecoratorIcon, IconData>{
  DecoratorIcon.blurOn: Icons.blur_on,
  DecoratorIcon.blurCircular: Icons.blur_circular,
  DecoratorIcon.circle: Icons.circle_outlined,
  DecoratorIcon.radio: Icons.radio_button_checked,
  DecoratorIcon.texture: Icons.texture,
  DecoratorIcon.gradient: Icons.gradient,
  DecoratorIcon.grain: Icons.grain,
  DecoratorIcon.layers: Icons.layers,
};

IconData iconFromKey(DecoratorIcon key) => _iconMap[key]!;
