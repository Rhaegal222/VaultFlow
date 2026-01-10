// lib/features/profile/widgets/button_interaction_picker.dart
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/layouts/row_layout.dart';
import 'package:vaultflow_app/features/timestamp/presentation/notifiers/button_style_notifier.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/justification_buttons/press_to_justify_button.dart';
import 'package:provider/provider.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/justification_buttons/slide_to_justify_button.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/stamp_buttons/press_to_stamp_button.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/stamp_buttons/slide_to_stamp_button.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class ButtonInteractionPicker extends StatefulWidget {
  const ButtonInteractionPicker({super.key});
  @override
  State<ButtonInteractionPicker> createState() =>
      _ButtonInteractionPickerState();
}

class _ButtonInteractionPickerState extends State<ButtonInteractionPicker> {
  bool _isStamped = false;

  @override
  Widget build(BuildContext context) {
    final notifier = context.watch<ButtonStyleNotifier>();
    final mode = notifier.interaction;
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final stampColors = notifier.stampColors();
    final justifyConfig = notifier.justifyConfig();
    final isSlide = mode == ButtonInteraction.slide;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Preview
        Container(
          height: 180,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: cs.surface,
            borderRadius: BorderRadius.circular(20),
          ),
          child: AnimatedSwitcher(
            duration: const Duration(milliseconds: 300),
            transitionBuilder: (child, animation) =>
                FadeTransition(opacity: animation, child: child),
            child: mode == ButtonInteraction.slide
                ? Column(
                    key: const ValueKey('slide_preview'),
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      SlideToStampButton(
                        isStamped: _isStamped,
                        onAction: () =>
                            setState(() => _isStamped = !_isStamped),
                        primaryColor: stampColors.primary,
                        errorColor: stampColors.error,
                        actionText: _isStamped
                            ? context.l10n.timestamp_slide_exit
                            : context.l10n.timestamp_slide_entry,
                      ),
                      const SizedBox(height: 8),
                      SlideToJustifyButton(
                        onAction: () {},
                        warningColor: justifyConfig.warningColor,
                        justificationText: context.l10n.timestamp_slide_delay,
                      ),
                    ],
                  )
                : Row(
                    key: const ValueKey('press_preview'),
                    mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                    children: [
                      PressToStampButton(
                        isStamped: _isStamped,
                        onAction: () =>
                            setState(() => _isStamped = !_isStamped),
                        size: 110,
                        primaryColor: stampColors.primary,
                        errorColor: stampColors.error,
                      ),
                      const SizedBox(height: 8),
                      PressToJustifyButton(
                        onAction: () {},
                        size: 110,
                        warningColor: justifyConfig.warningColor,
                        justificationText: context.l10n.timestamp_press_justify,
                      ),
                    ],
                  ),
          ),
        ),
        const SizedBox(height: 12),

        ControlRow(
          spacing: LayoutConstants.spacing8,
          children: [
            ControlButton(
              label: context.l10n.timestamp_interaction_slide,
              onPressed: () {
                if (mode != ButtonInteraction.slide) {
                  setState(() => _isStamped = false);
                }
                notifier.setInteraction(ButtonInteraction.slide);
              },
              icon: PhosphorIcons.handSwipeRight(PhosphorIconsStyle.light),
              variant: isSlide ? ButtonVariant.filled : ButtonVariant.outlined,
              height: 48,
            ),
            ControlButton(
              label: context.l10n.timestamp_interaction_press,
              onPressed: () {
                if (mode != ButtonInteraction.press) {
                  setState(() => _isStamped = false);
                }
                notifier.setInteraction(ButtonInteraction.press);
              },
              icon: PhosphorIcons.handTap(PhosphorIconsStyle.light),
              variant: !isSlide ? ButtonVariant.filled : ButtonVariant.outlined,
              height: 48,
            ),
          ],
        ),
      ],
    );
  }
}

