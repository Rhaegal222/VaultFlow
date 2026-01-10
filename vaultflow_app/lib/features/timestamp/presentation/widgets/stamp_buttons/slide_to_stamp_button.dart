// lib/features/dashboard/widgets/buttons/stamp_buttons/slide_to_stamp_button.dart
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/buttons/slide_to_action.dart';

class SlideToStampButton extends SlideToActionButton {
  SlideToStampButton({
    super.key,
    required bool isStamped,
    required super.onAction,
    required String actionText,
    super.height,
    Color? primaryColor,
    Color? errorColor,
    super.animationDuration,
    super.slideThreshold,
    bool enableHapticFeedback = true,
    super.isDisabled,
  }) : super(
          isActive: isStamped,
          text: actionText,
          baseColor: isStamped
              ? (errorColor ?? Colors.red)
              : (primaryColor ?? Colors.green),
          icon: isStamped
              ? PhosphorIcons.arrowCircleLeft(PhosphorIconsStyle.light)
              : PhosphorIcons.arrowCircleRight(PhosphorIconsStyle.light),
          enableHaptic: enableHapticFeedback,
        );

  @override
  SlideToActionButtonState<SlideToStampButton> createState() {
    return _SlideToStampButtonState();
  }
}

class _SlideToStampButtonState
    extends SlideToActionButtonState<SlideToStampButton> {}

