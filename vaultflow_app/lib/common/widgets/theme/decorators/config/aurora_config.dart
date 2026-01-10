// config/aurora_config.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_interfaces.dart';

import '../core/decorator_base.dart';
import '../effects/aurora_effect.dart';

class AuroraDecoratorConfig extends DecoratorConfigBase
    implements
        IIntensityDecorator,
        IBorderRadiusDecorator,
        IAnimationSpeedDecorator,
        IColorsDecorator {
  @override
  final double intensity;

  @override
  final List<Color>? colors;

  @override
  final double animationSpeed;

  @override
  final double borderRadius;

  AuroraDecoratorConfig({
    this.intensity = 0.8,
    this.colors,
    this.animationSpeed = 1.0,
    this.borderRadius = 16.0,
  });

  @override
  String get type => 'aurora';

  @override
  String get displayName => 'Aurora';

  @override
  String get description => 'Dinamico e vivace';

  @override
  IconData get icon => Icons.auto_awesome;

  @override
  List<Color> get gradientColors => [
        Colors.purple.shade300,
        Colors.pink.shade300,
      ];

  @override
  Map<String, dynamic> toJson() => {
        'type': type,
        'intensity': intensity,
        'colors': colors?.map((c) => c.toARGB32()).toList(),
        'animationSpeed': animationSpeed,
        'borderRadius': borderRadius,
      };

  factory AuroraDecoratorConfig.fromJson(Map<String, dynamic> json) {
    return AuroraDecoratorConfig(
      intensity: (json['intensity'] as num?)?.toDouble() ?? 0.8,
      colors: json['colors'] != null
          ? (json['colors'] as List<dynamic>)
              .map((c) => Color(c as int))
              .toList()
          : null,
      animationSpeed: (json['animationSpeed'] as num?)?.toDouble() ?? 1.0,
      borderRadius: (json['borderRadius'] as num?)?.toDouble() ?? 16.0,
    );
  }

  @override
  bool validate() {
    return intensity >= 0.0 &&
        intensity <= 1.0 &&
        animationSpeed >= 0.1 &&
        animationSpeed <= 3.0 &&
        borderRadius >= 0.0;
  }

  @override
  Widget applyTo(Widget child) {
    return AuroraEffect(
      intensity: intensity,
      colors: colors,
      animationSpeed: animationSpeed,
      borderRadius: borderRadius,
      child: child,
    );
  }

  AuroraDecoratorConfig copyWith({
    double? intensity,
    List<Color>? colors,
    double? animationSpeed,
    double? borderRadius,
  }) {
    return AuroraDecoratorConfig(
      intensity: intensity ?? this.intensity,
      colors: colors ?? this.colors,
      animationSpeed: animationSpeed ?? this.animationSpeed,
      borderRadius: borderRadius ?? this.borderRadius,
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

  static AuroraDecoratorConfig defaultConfig() => AuroraDecoratorConfig();
}

