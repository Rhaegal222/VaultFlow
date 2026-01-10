// config/decorator_interfaces.dart
import 'package:flutter/material.dart';

/// Interface per decoratori con controllo intensità
abstract class IIntensityDecorator {
  double get intensity;
  dynamic copyWith({double? intensity});
}

/// Interface per decoratori con controllo trasparenza
abstract class ITransparencyDecorator {
  double get transparency;
  dynamic copyWith({double? transparency});
}

/// Interface per decoratori con controllo blur
abstract class IBlurDecorator {
  double get blurStrength;
  dynamic copyWith({double? blurStrength});
}

/// Interface per decoratori con controllo border radius
abstract class IBorderRadiusDecorator {
  double get borderRadius;
  dynamic copyWith({double? borderRadius});
}

/// Interface per decoratori con controllo noise
abstract class INoiseDecorator {
  double get noiseOpacity;
  dynamic copyWith({double? noiseOpacity});
}

/// Interface per decoratori con tint color
abstract class ITintColorDecorator {
  Color? get tintColor;
  dynamic copyWith({Color? tintColor});
}

/// Interface per decoratori con background color
abstract class IBackgroundColorDecorator {
  Color? get backgroundColor;
  dynamic copyWith({Color? backgroundColor});
}

/// Interface per decoratori con shadow color
abstract class IShadowColorDecorator {
  Color? get shadowColor;
  dynamic copyWith({Color? shadowColor});
}

/// Interface per decoratori con border width
abstract class IBorderWidthDecorator {
  double get borderWidth;
  dynamic copyWith({double? borderWidth});
}

/// Interface per decoratori con controlli boolean
abstract class IBooleanDecorator {
  bool get hasBorder;
  dynamic copyWith({bool? hasBorder});
}

/// Interface per decoratori con controllo pressed state
abstract class IPressedDecorator {
  bool get isPressed;
  dynamic copyWith({bool? isPressed});
}

/// Interface per decoratori con controllo inverted state
abstract class IInvertedDecorator {
  bool get isInverted;
  dynamic copyWith({bool? isInverted});
}

/// Interface per decoratori con velocità animazione
abstract class IAnimationSpeedDecorator {
  double get animationSpeed;
  dynamic copyWith({double? animationSpeed});
}

/// Interface per decoratori con colori multipli
abstract class IColorsDecorator {
  List<Color>? get colors;
  dynamic copyWith({List<Color>? colors});
}
