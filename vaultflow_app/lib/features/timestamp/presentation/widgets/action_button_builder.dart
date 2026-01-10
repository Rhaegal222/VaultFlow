import 'package:flutter/material.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/justification_buttons/press_to_justify_button.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/justification_buttons/slide_to_justify_button.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/stamp_buttons/press_to_stamp_button.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/stamp_buttons/slide_to_stamp_button.dart';
import 'package:vaultflow_app/features/timestamp/presentation/notifiers/button_style_notifier.dart';
import 'package:provider/provider.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class ActionButtonBuilder extends StatelessWidget {
  final bool isStamped;
  final bool isOfflineMode;
  final JustificationType? requiredJustification;
  final bool isLoading;
  final VoidCallback onStamp;
  final VoidCallback onJustify;
  final bool isDisabled;

  final bool hasPendingOperations;

  const ActionButtonBuilder({
    super.key,
    required this.isStamped,
    required this.isOfflineMode,
    required this.requiredJustification,
    required this.isLoading,
    required this.onStamp,
    required this.onJustify,
    this.isDisabled = false,
    this.hasPendingOperations = false,
  });

  @override
  Widget build(BuildContext context) {
    final style = context.watch<ButtonStyleNotifier>();
    final interaction = style.interaction;
    final stampColors = style.stampColors();
    final justifyConfig = style.justifyConfig();

    final needJustification = requiredJustification != null;

    // Stato visuale corrente
    final String stateKey = needJustification
        ? 'justify-${interaction.name}'
        : isLoading
            ? 'loading'
            : 'stamp-${interaction.name}-$isStamped-$isOfflineMode';

    final Widget child = needJustification
        ? _buildJustify(context, interaction, justifyConfig.warningColor)
        : _buildStamp(
            context, interaction, stampColors.primary, stampColors.error);

    return Column(
      children: [
        if (hasPendingOperations) _buildOfflineIndicator(context),
        AnimatedSwitcher(
          duration: const Duration(milliseconds: 220),
          switchInCurve: Curves.easeOut,
          switchOutCurve: Curves.easeIn,
          child: KeyedSubtree(key: ValueKey(stateKey), child: child),
        ),
      ],
    );
  }

  /// Indicatore offline sopra il bottone
  Widget _buildOfflineIndicator(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      decoration: BoxDecoration(
        color: cs.onTertiary.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: cs.onTertiary, width: 1.5),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 8,
            height: 8,
            decoration: BoxDecoration(
              color: cs.onTertiary,
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 8),
          Text(
            context.l10n.timestamp_localDataWaitingSync,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: cs.onTertiary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildJustify(
      BuildContext context, ButtonInteraction interaction, Color warningColor) {
    final isForLateArrival =
        requiredJustification == JustificationType.lateEntry;
    switch (interaction) {
      case ButtonInteraction.slide:
        return SlideToJustifyButton(
          justificationText: isForLateArrival
              ? context.l10n.timestamp_slide_delay
              : context.l10n.timestamp_slide_exit,
          onAction: onJustify,
          warningColor: warningColor,
          isForDelay: isForLateArrival,
        );
      case ButtonInteraction.press:
        return PressToJustifyButton(
          onAction: onJustify,
          warningColor: warningColor,
          isForDelay: isForLateArrival,
          justificationText: context.l10n.timestamp_press_justify,
        );
    }
  }

  Widget _buildStamp(
    BuildContext context,
    ButtonInteraction interaction,
    Color primaryColor,
    Color errorColor,
  ) {
    switch (interaction) {
      case ButtonInteraction.slide:
        return SlideToStampButton(
          onAction: onStamp,
          isStamped: isStamped,
          primaryColor: primaryColor,
          errorColor: errorColor,
          isDisabled: isDisabled,
          actionText: isStamped
              ? context.l10n.timestamp_slide_exit
              : context.l10n.timestamp_slide_entry,
        );
      case ButtonInteraction.press:
        return PressToStampButton(
          onAction: onStamp,
          isStamped: isStamped,
          primaryColor: primaryColor,
          errorColor: errorColor,
          isDisabled: isDisabled,
        );
    }
  }
}

