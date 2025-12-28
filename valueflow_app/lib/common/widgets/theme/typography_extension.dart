import 'package:flutter/material.dart';

class TypographyExtension extends ThemeExtension<TypographyExtension> {
  final TextStyle monoData;

  const TypographyExtension({
    required this.monoData,
  });

  factory TypographyExtension.light() {
    return const TypographyExtension(
      monoData: TextStyle(
        fontFamily: 'Nunito',
        color: Color(0xFF1A1A1A),
        fontWeight: FontWeight.normal,
      ),
    );
  }

  factory TypographyExtension.dark() {
    return const TypographyExtension(
      monoData: TextStyle(
        fontFamily: 'Nunito',
        color: Color(0xFFE0E0E0),
        fontWeight: FontWeight.normal,
      ),
    );
  }

  @override
  ThemeExtension<TypographyExtension> copyWith({
    TextStyle? monoData,
  }) {
    return TypographyExtension(
      monoData: monoData ?? this.monoData,
    );
  }

  @override
  ThemeExtension<TypographyExtension> lerp(
    covariant ThemeExtension<TypographyExtension>? other,
    double t,
  ) {
    if (other is! TypographyExtension) {
      return this;
    }
    return TypographyExtension(
      monoData: TextStyle.lerp(monoData, other.monoData, t)!,
    );
  }
}
