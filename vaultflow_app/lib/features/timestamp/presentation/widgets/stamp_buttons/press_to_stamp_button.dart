// lib/features/dashboard/widgets/buttons/stamp_buttons/press_to_stamp_button.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/buttons/circular_action_button.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';

class PressToStampButton extends CircularActionButton {
  final String? actionText;
  final bool isStamped;
  final Color primaryColor;
  final Color errorColor;

  const PressToStampButton({
    super.key,
    required this.isStamped,
    required super.onAction,
    super.size,
    required this.primaryColor,
    required this.errorColor,
    this.actionText,
    super.isDisabled = false,
  }) : super(isActive: isStamped);

  @override
  CircularActionButtonState<PressToStampButton> createState() =>
      _PressToStampButtonState();
}

class _PressToStampButtonState
    extends CircularActionButtonState<PressToStampButton> {
  @override
  Color get baseColor {
    final group = widget.isStamped ? 'red' : 'green';
    return FeatureColors.getColorFor(group, 2);
  }

  @override
  Gradient? get gradient {
    // Bento-style gradient
    // Start -> Green
    // Stop -> Red
    final group = widget.isStamped ? 'red' : 'green';

    return LinearGradient(
      begin: Alignment.topLeft,
      end: Alignment.bottomRight,
      colors: [
        FeatureColors.getColorFor(group, 1),
        FeatureColors.getColorFor(group, 3),
      ],
    );
  }

  @override
  IconData get icon =>
      widget.isStamped ? Icons.stop_rounded : Icons.play_arrow_rounded;

  @override
  String get label =>
      widget.actionText ?? (widget.isStamped ? 'STOP' : 'START');
}

