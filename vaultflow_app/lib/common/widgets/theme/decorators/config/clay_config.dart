// config/clay_config.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/app/config/app_defaults.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_interfaces.dart';

import '../core/decorator_base.dart';
import '../utilities/color_converter.dart';
import '../effects/clay_effect.dart';

class ClayDecoratorConfig extends DecoratorConfigBase
    implements
        IIntensityDecorator,
        IBackgroundColorDecorator,
        IShadowColorDecorator,
        IBorderRadiusDecorator,
        IBorderWidthDecorator {
  @override
  final double intensity;

  @override
  final Color? backgroundColor;

  @override
  final Color? shadowColor;

  @override
  final double borderRadius;

  @override
  final double borderWidth;

  ClayDecoratorConfig({
    this.intensity = AppDefaults.clayIntensity,
    this.backgroundColor,
    this.shadowColor,
    this.borderRadius = AppDefaults.clayBorderRadius,
    this.borderWidth = AppDefaults.clayBorderWidth,
  });

  @override
  String get type => 'clay';

  @override
  String get displayName => 'Clay';

  @override
  String get description => 'Plastico e bold';

  @override
  IconData get icon => Icons.interests;

  @override
  List<Color> get gradientColors => [
        Colors.orange.shade300,
        Colors.deepOrange.shade400,
      ];

  @override
  Map<String, dynamic> toJson() => {
        'type': type,
        'intensity': intensity,
        'backgroundColor': backgroundColor != null
            ? const ColorConverter().toJson(backgroundColor)
            : null,
        'shadowColor': shadowColor != null
            ? const ColorConverter().toJson(shadowColor)
            : null,
        'borderRadius': borderRadius,
        'borderWidth': borderWidth,
      };

  factory ClayDecoratorConfig.fromJson(Map<String, dynamic> json) {
    return ClayDecoratorConfig(
      intensity: (json['intensity'] as num?)?.toDouble() ?? 0.4,
      backgroundColor: json['backgroundColor'] != null
          ? const ColorConverter().fromJson(json['backgroundColor'])
          : null,
      shadowColor: json['shadowColor'] != null
          ? const ColorConverter().fromJson(json['shadowColor'])
          : null,
      borderRadius: (json['borderRadius'] as num?)?.toDouble() ?? 24.0,
      borderWidth: (json['borderWidth'] as num?)?.toDouble() ?? 3.0,
    );
  }

  @override
  bool validate() {
    return intensity >= 0.0 &&
        intensity <= 1.0 &&
        borderRadius >= 0.0 &&
        borderWidth >= 0.0;
  }

  @override
  Widget applyTo(Widget child) {
    return ClayEffect(
      intensity: intensity,
      backgroundColor: backgroundColor,
      shadowColor: shadowColor,
      borderRadius: borderRadius,
      borderWidth: borderWidth,
      child: child,
    );
  }

  ClayDecoratorConfig copyWith({
    double? intensity,
    Color? backgroundColor,
    Color? shadowColor,
    double? borderRadius,
    double? borderWidth,
  }) {
    return ClayDecoratorConfig(
      intensity: intensity ?? this.intensity,
      backgroundColor: backgroundColor ?? this.backgroundColor,
      shadowColor: shadowColor ?? this.shadowColor,
      borderRadius: borderRadius ?? this.borderRadius,
      borderWidth: borderWidth ?? this.borderWidth,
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

  static ClayDecoratorConfig defaultConfig() => ClayDecoratorConfig();
}

