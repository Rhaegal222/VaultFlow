import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/buttons/slide_to_action.dart';

class SlideToJustifyButton extends SlideToActionButton {
  SlideToJustifyButton({
    super.key,
    required super.onAction,
    required String justificationText,
    Color? warningColor,
    super.height,
    super.animationDuration,
    super.slideThreshold,
    bool enableHapticFeedback = true,
    bool isForDelay = true,
  }) : super(
          isActive: true,
          text: justificationText,
          baseColor: warningColor ?? Colors.amber,
          icon: PhosphorIcons.clipboardText(PhosphorIconsStyle.light),
          enableHaptic: enableHapticFeedback,
        );

  @override
  SlideToActionButtonState<SlideToJustifyButton> createState() {
    return _SlideToJustifyButtonState();
  }
}

class _SlideToJustifyButtonState
    extends SlideToActionButtonState<SlideToJustifyButton> {}

