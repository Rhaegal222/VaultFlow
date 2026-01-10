// config/neumorphic_config.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_interfaces.dart';

import '../core/decorator_base.dart';
import '../utilities/color_converter.dart';
import '../effects/neumorphic_effect.dart';

class NeumorphicDecoratorConfig extends DecoratorConfigBase
    implements
        IIntensityDecorator,
        IBackgroundColorDecorator,
        IBorderRadiusDecorator,
        IPressedDecorator,
        IInvertedDecorator {
  @override
  final double intensity;

  @override
  final Color? backgroundColor;

  @override
  final double borderRadius;

  @override
  final bool isPressed;

  @override
  final bool isInverted;

  NeumorphicDecoratorConfig({
    this.intensity = 0.7,
    this.backgroundColor,
    this.borderRadius = 16.0,
    this.isPressed = false,
    this.isInverted = false,
  });

  @override
  String get type => 'neumorphic';

  @override
  String get displayName => 'Neumorphic';

  @override
  String get description => 'Soft e minimale';

  @override
  IconData get icon => Icons.circle_outlined;

  @override
  List<Color> get gradientColors => [
        Colors.grey.shade300,
        Colors.grey.shade500,
      ];

  @override
  Map<String, dynamic> toJson() => {
        'type': type,
        'intensity': intensity,
        'backgroundColor': backgroundColor != null
            ? const ColorConverter().toJson(backgroundColor)
            : null,
        'borderRadius': borderRadius,
        'isPressed': isPressed,
        'isInverted': isInverted,
      };

  factory NeumorphicDecoratorConfig.fromJson(Map<String, dynamic> json) {
    return NeumorphicDecoratorConfig(
      intensity: (json['intensity'] as num?)?.toDouble() ?? 0.7,
      backgroundColor: json['backgroundColor'] != null
          ? const ColorConverter().fromJson(json['backgroundColor'])
          : null,
      borderRadius: (json['borderRadius'] as num?)?.toDouble() ?? 16.0,
      isPressed: json['isPressed'] as bool? ?? false,
      isInverted: json['isInverted'] as bool? ?? false,
    );
  }

  @override
  bool validate() {
    return intensity >= 0.0 && intensity <= 1.0 && borderRadius >= 0.0;
  }

  @override
  Widget applyTo(Widget child) {
    return NeumorphicEffect(
      intensity: intensity,
      backgroundColor: backgroundColor,
      borderRadius: borderRadius,
      isPressed: isPressed,
      isInverted: isInverted,
      child: child,
    );
  }

  NeumorphicDecoratorConfig copyWith({
    double? intensity,
    Color? backgroundColor,
    double? borderRadius,
    bool? isPressed,
    bool? isInverted,
  }) {
    return NeumorphicDecoratorConfig(
      intensity: intensity ?? this.intensity,
      backgroundColor: backgroundColor ?? this.backgroundColor,
      borderRadius: borderRadius ?? this.borderRadius,
      isPressed: isPressed ?? this.isPressed,
      isInverted: isInverted ?? this.isInverted,
    );
  }

  @override
  Widget buildControlPanel(
    TextTheme tt,
    ColorScheme cs,
    Function(DecoratorConfigBase) onUpdate,
  ) {
    return const SizedBox.shrink();
  }

  static NeumorphicDecoratorConfig defaultConfig() =>
      NeumorphicDecoratorConfig();
}

