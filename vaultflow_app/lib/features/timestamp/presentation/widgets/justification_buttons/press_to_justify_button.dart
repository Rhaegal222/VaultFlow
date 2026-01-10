import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/buttons/circular_action_button.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';

class PressToJustifyButton extends CircularActionButton {
  final bool isForDelay;
  final Color warningColor;
  final String justificationText;

  const PressToJustifyButton({
    super.key,
    required super.onAction,
    super.size,
    this.isForDelay = true,
    required this.warningColor,
    required this.justificationText,
  }) : super(isActive: true);

  @override
  CircularActionButtonState<PressToJustifyButton> createState() =>
      _PressToJustifyButtonState();
}

class _PressToJustifyButtonState
    extends CircularActionButtonState<PressToJustifyButton> {
  @override
  Color get baseColor => FeatureColors.getColorFor('orange', 2);

  @override
  Gradient? get gradient {
    // Bento-style gradient for justification (Amber/Orange)
    const group = 'yellow';
    return LinearGradient(
      begin: Alignment.topLeft,
      end: Alignment.bottomRight,
      colors: [
        FeatureColors.getColorFor(group, 3),
        FeatureColors.getColorFor(group, 1),
      ],
    );
  }

  @override
  IconData get icon => PhosphorIcons.clipboardText(PhosphorIconsStyle.light);

  @override
  String get label => widget.justificationText.toUpperCase();
}

