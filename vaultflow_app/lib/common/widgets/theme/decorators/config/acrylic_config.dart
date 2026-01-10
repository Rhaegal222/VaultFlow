// config/acrylic_config.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_interfaces.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/effects/acrylic_effect.dart';
import '../core/decorator_base.dart';
import '../utilities/color_converter.dart';

class AcrylicDecoratorConfig extends DecoratorConfigBase
    implements
        IIntensityDecorator,
        ITransparencyDecorator,
        IBlurDecorator,
        IBorderRadiusDecorator,
        INoiseDecorator,
        ITintColorDecorator {
  @override
  final double intensity;

  @override
  final Color? tintColor;

  @override
  final double borderRadius;

  @override
  final double noiseOpacity;

  @override
  final double blurStrength;

  @override
  final double transparency;

  AcrylicDecoratorConfig({
    this.intensity = 0.7,
    this.tintColor,
    this.borderRadius = 8.0,
    this.noiseOpacity = 0.02,
    this.blurStrength = 1.0,
    this.transparency = 0.8,
  });

  @override
  String get type => 'acrylic';

  @override
  String get displayName => 'Acrylic';

  @override
  String get description => 'Stile Windows (blur)';

  @override
  IconData get icon => Icons.blur_circular;

  @override
  List<Color> get gradientColors => [
        Colors.cyan.shade200,
        Colors.blue.shade300,
      ];

  @override
  Map<String, dynamic> toJson() => {
        'type': type,
        'intensity': intensity,
        'tintColor':
            tintColor != null ? const ColorConverter().toJson(tintColor) : null,
        'borderRadius': borderRadius,
        'noiseOpacity': noiseOpacity,
        'blurStrength': blurStrength,
        'transparency': transparency,
      };

  factory AcrylicDecoratorConfig.fromJson(Map<String, dynamic> json) {
    return AcrylicDecoratorConfig(
      intensity: (json['intensity'] as num?)?.toDouble() ?? 0.7,
      tintColor: json['tintColor'] != null
          ? const ColorConverter().fromJson(json['tintColor'])
          : null,
      borderRadius: (json['borderRadius'] as num?)?.toDouble() ?? 8.0,
      noiseOpacity: (json['noiseOpacity'] as num?)?.toDouble() ?? 0.02,
      blurStrength: (json['blurStrength'] as num?)?.toDouble() ?? 1.0,
      transparency: (json['transparency'] as num?)?.toDouble() ?? 0.8,
    );
  }

  @override
  bool validate() {
    return intensity >= 0.0 &&
        intensity <= 1.0 &&
        borderRadius >= 0.0 &&
        noiseOpacity >= 0.0 &&
        noiseOpacity <= 1.0 &&
        blurStrength >= 0.1 &&
        blurStrength <= 2.0 &&
        transparency >= 0.1 &&
        transparency <= 1.0;
  }

  @override
  Widget applyTo(Widget child) {
    return AcrylicEffect(
      intensity: intensity,
      tintColor: tintColor,
      borderRadius: borderRadius,
      noiseOpacity: noiseOpacity,
      blurStrength: blurStrength,
      transparency: transparency,
      child: child,
    );
  }

  AcrylicDecoratorConfig copyWith({
    double? intensity,
    Color? tintColor,
    double? borderRadius,
    double? noiseOpacity,
    double? blurStrength,
    double? transparency,
  }) {
    return AcrylicDecoratorConfig(
      intensity: intensity ?? this.intensity,
      tintColor: tintColor ?? this.tintColor,
      borderRadius: borderRadius ?? this.borderRadius,
      noiseOpacity: noiseOpacity ?? this.noiseOpacity,
      blurStrength: blurStrength ?? this.blurStrength,
      transparency: transparency ?? this.transparency,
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

  static AcrylicDecoratorConfig defaultConfig() => AcrylicDecoratorConfig();
}

