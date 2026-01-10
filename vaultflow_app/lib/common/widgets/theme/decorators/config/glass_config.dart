// config/glass_config.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_interfaces.dart';

import '../core/decorator_base.dart';
import '../utilities/color_converter.dart';
import '../effects/glass_effect.dart';

class GlassDecoratorConfig extends DecoratorConfigBase
    implements
        IIntensityDecorator,
        ITintColorDecorator,
        IBorderRadiusDecorator,
        IBorderWidthDecorator,
        IBooleanDecorator {
  @override
  final double intensity;

  @override
  final Color? tintColor;

  @override
  final double borderRadius;

  @override
  final double borderWidth;

  @override
  final bool hasBorder;

  GlassDecoratorConfig({
    this.intensity = 0.2,
    this.tintColor,
    this.borderRadius = 16.0,
    this.borderWidth = 1.0,
    this.hasBorder = true,
  });

  @override
  String get type => 'glass';

  @override
  String get displayName => 'Glass';

  @override
  String get description => 'Trasparente e moderno';

  @override
  IconData get icon => Icons.blur_on;

  @override
  List<Color> get gradientColors => [
        Colors.blue.shade200,
        Colors.blue.shade400,
      ];

  @override
  Map<String, dynamic> toJson() => {
        'type': type,
        'intensity': intensity,
        'tintColor':
            tintColor != null ? const ColorConverter().toJson(tintColor) : null,
        'borderRadius': borderRadius,
        'borderWidth': borderWidth,
        'hasBorder': hasBorder,
      };

  factory GlassDecoratorConfig.fromJson(Map<String, dynamic> json) {
    return GlassDecoratorConfig(
      intensity: (json['intensity'] as num?)?.toDouble() ?? 0.2,
      tintColor: json['tintColor'] != null
          ? const ColorConverter().fromJson(json['tintColor'])
          : null,
      borderRadius: (json['borderRadius'] as num?)?.toDouble() ?? 16.0,
      borderWidth: (json['borderWidth'] as num?)?.toDouble() ?? 1.0,
      hasBorder: json['hasBorder'] as bool? ?? true,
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
    return GlassEffect(
      intensity: intensity,
      tintColor: tintColor,
      borderRadius: borderRadius,
      borderWidth: borderWidth,
      hasBorder: hasBorder,
      child: child,
    );
  }

  GlassDecoratorConfig copyWith({
    double? intensity,
    Color? tintColor,
    double? borderRadius,
    double? borderWidth,
    bool? hasBorder,
  }) {
    return GlassDecoratorConfig(
      intensity: intensity ?? this.intensity,
      tintColor: tintColor ?? this.tintColor,
      borderRadius: borderRadius ?? this.borderRadius,
      borderWidth: borderWidth ?? this.borderWidth,
      hasBorder: hasBorder ?? this.hasBorder,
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

  static GlassDecoratorConfig defaultConfig() => GlassDecoratorConfig();
}

