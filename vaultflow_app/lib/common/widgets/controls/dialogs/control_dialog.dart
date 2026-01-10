// lib/core/ui/controls/dialogs/control_dialog.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'text_input_dialog_body.dart';

@immutable
class DialogAction<T> {
  final String label;
  final IconData? icon;
  final bool isPrimary;
  final bool isDestructive;
  final VoidCallback? onPressed;
  final T? result;
  final bool autoPop;

  const DialogAction({
    required this.label,
    this.icon,
    this.isPrimary = false,
    this.isDestructive = false,
    this.onPressed,
    this.result,
    this.autoPop = true,
  });
}

class ControlDialog {
  const ControlDialog._();

  static Future<T?> show<T>({
    required BuildContext context,
    required String title,
    required Widget child,
    IconData? titleIcon,
    Color? titleIconColor,
    List<DialogAction<T>> actions = const [],
    bool barrierDismissible = true,
    bool useSafeArea = true,
    double? maxWidth,
    double? maxHeight,
    EdgeInsets insetPadding =
        const EdgeInsets.symmetric(horizontal: 24, vertical: 24),
    bool showDivider = true,
  }) {
    return showDialog<T>(
      context: context,
      barrierDismissible: barrierDismissible,
      builder: (dialogCtx) {
        final theme = Theme.of(dialogCtx);
        final cs = theme.colorScheme;

        final dialog = Center(
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxWidth: maxWidth ?? 480,
              maxHeight:
                  maxHeight ?? MediaQuery.of(dialogCtx).size.height * 0.88,
            ),
            child: Material(
              color: Colors.transparent,
              child: Container(
                decoration: _dialogDecoration(cs, theme.brightness),
                clipBehavior: Clip.antiAlias,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    // HEADER
                    Padding(
                      padding: const EdgeInsets.fromLTRB(20, 20, 20, 12),
                      child: _DialogHeader(
                        title: title,
                        icon: titleIcon,
                        iconColor: titleIconColor,
                      ),
                    ),
                    if (showDivider)
                      _HairlineDivider(
                          color: cs.outlineVariant.withValues(alpha: 0.6)),

                    // BODY (scrollable)
                    Flexible(
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.fromLTRB(20, 16, 20, 16),
                        child: child,
                      ),
                    ),

                    // FOOTER
                    if (actions.isNotEmpty) ...[
                      if (showDivider)
                        _HairlineDivider(
                          color: cs.outlineVariant.withValues(alpha: 0.5),
                        ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
                        child: _DialogFooter<T>(actions: actions),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
        );

        final padded = Padding(padding: insetPadding, child: dialog);
        return useSafeArea ? SafeArea(child: padded) : padded;
      },
    );
  }

  static Future<void> showError(
    BuildContext context, {
    required String message,
    String title = 'Errore',
    VoidCallback? onRetry,
  }) {
    return show(
      context: context,
      title: title,
      titleIcon: Icons.error_outline,
      titleIconColor: Theme.of(context).colorScheme.error,
      child: Text(message),
      actions: [
        DialogAction(
          label: 'Chiudi',
          onPressed: onRetry ?? () {},
        ),
      ],
    );
  }

  static Future<void> showSuccess(
    BuildContext context, {
    required String message,
    String title = 'Successo',
  }) {
    return show(
      context: context,
      title: title,
      titleIcon: Icons.check_circle_outline,
      titleIconColor: Colors.green,
      child: Text(message),
      actions: [
        DialogAction(
          label: 'OK',
          onPressed: () {},
        ),
      ],
    );
  }

  static Future<bool> showConfirmation(
    BuildContext context, {
    required String title,
    required String message,
    String confirmText = 'Conferma',
    String cancelText = 'Annulla',
    bool isDestructive = false,
  }) async {
    final result = await show<bool>(
      context: context,
      title: title,
      child: Text(message),
      actions: [
        DialogAction(
          label: cancelText,
          result: false,
        ),
        DialogAction(
          label: confirmText,
          isPrimary: true,
          isDestructive: isDestructive,
          result: true,
        ),
      ],
    );
    return result ?? false;
  }

  static Future<String?> showTextInput(
    BuildContext context, {
    required String title,
    String? message,
    String? hintText,
    String? initialValue,
    String confirmText = 'Conferma',
    String cancelText = 'Annulla',
    TextInputType keyboardType = TextInputType.text,
    int? maxLength,
    int maxLines = 1,
    bool obscureText = false,
    String? Function(String?)? validator,
  }) {
    final GlobalKey<TextInputDialogBodyState> bodyKey = GlobalKey();

    return show<String>(
      context: context,
      title: title,
      child: TextInputDialogBody(
        key: bodyKey,
        message: message,
        hintText: hintText,
        initialValue: initialValue,
        keyboardType: keyboardType,
        maxLength: maxLength,
        maxLines: maxLines,
        obscureText: obscureText,
        validator: validator,
      ),
      actions: [
        DialogAction(
          label: cancelText,
          onPressed: () {},
        ),
        DialogAction(
          label: confirmText,
          isPrimary: true,
          autoPop: false,
          onPressed: () {
            final text = bodyKey.currentState?.submit();
            if (text != null) {
              Navigator.of(context, rootNavigator: true).pop(text);
            }
          },
        ),
      ],
    );
  }

  static BoxDecoration _dialogDecoration(ColorScheme cs, Brightness b) {
    final isDark = b == Brightness.dark;
    return BoxDecoration(
      color: cs.surface,
      borderRadius: BorderRadius.circular(20),
      boxShadow: [
        BoxShadow(
          color: isDark ? Colors.black38 : Colors.black12,
          blurRadius: 16,
          offset: const Offset(0, 8),
        ),
      ],
      border: Border.all(color: cs.outlineVariant.withValues(alpha: 0.25)),
    );
  }
}

class _HairlineDivider extends StatelessWidget {
  final Color color;
  const _HairlineDivider({required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(height: 1, color: color);
  }
}

class _DialogHeader extends StatelessWidget {
  final String title;
  final IconData? icon;
  final Color? iconColor;

  const _DialogHeader({
    required this.title,
    this.icon,
    this.iconColor,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        if (icon != null) ...[
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: (iconColor ?? cs.primary).withValues(alpha: 0.12),
            ),
            child: Icon(icon, color: iconColor ?? cs.primary, size: 22),
          ),
          const SizedBox(width: 12),
        ],
        Expanded(
          child: Text(
            title,
            style: theme.textTheme.titleMedium
                ?.copyWith(fontWeight: FontWeight.w600),
          ),
        ),
      ],
    );
  }
}

class _DialogFooter<T> extends StatelessWidget {
  final List<DialogAction<T>> actions;
  const _DialogFooter({required this.actions});

  @override
  Widget build(BuildContext context) {
    if (actions.isEmpty) return const SizedBox.shrink();

    // 1. Identifichiamo i ruoli per posizionarli correttamente
    // Cerchiamo l'azione principale o distruttiva (quella che deve stare a destra)
    final actionBtn = actions.firstWhere((a) => a.isPrimary || a.isDestructive,
        orElse: () => actions.last);
    // Cerchiamo l'azione secondaria/annulla (quella che deve stare a sinistra)
    final cancelBtn =
        actions.firstWhere((a) => a != actionBtn, orElse: () => actions.first);

    // CASO 1: Un solo pulsante (centrato)
    if (actions.length == 1) {
      return Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(minWidth: 96, maxWidth: 240),
          child: _buildButton(context, actions.first),
        ),
      );
    }

    // CASO 2: Due pulsanti (Screenshot 2 e 3 corretti)
    // Layout: [Annulla] [Conferma/Rifiuta]
    if (actions.length == 2) {
      return Row(
        children: [
          Expanded(child: _buildButton(context, cancelBtn)), // Sinistra
          const SizedBox(width: LayoutConstants.spacing8),
          Expanded(child: _buildButton(context, actionBtn)), // Destra
        ],
      );
    }

    // CASO 3: Tre pulsanti (Screenshot 1 corretto)
    // Layout: [Rifiuta] [Approva] sopra, [Annulla] sotto
    if (actions.length == 3) {
      final primary =
          actions.firstWhere((a) => a.isPrimary, orElse: () => actions.last);
      final destructive = actions.firstWhere((a) => a.isDestructive,
          orElse: () => actions.first);
      final secondary = actions.firstWhere(
          (a) => !a.isPrimary && !a.isDestructive,
          orElse: () => actions.first);

      return Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            children: [
              Expanded(child: _buildButton(context, destructive)), // Sinistra
              const SizedBox(width: LayoutConstants.spacing8),
              Expanded(child: _buildButton(context, primary)), // Destra
            ],
          ),
          const SizedBox(height: LayoutConstants.spacing8),
          SizedBox(
            width: double.infinity,
            child: _buildButton(context, secondary), // Sotto, largo
          ),
        ],
      );
    }

    // DEFAULT: Più di 3 pulsanti (colonna standard)
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (int i = 0; i < actions.length; i++) ...[
          _buildButton(context, actions[i]),
          if (i < actions.length - 1)
            const SizedBox(height: LayoutConstants.spacing8),
        ]
      ],
    );
  }

  Widget _buildButton(BuildContext context, DialogAction<T> a) {
    return ControlButton(
      label: a.label,
      icon: a.icon,
      variant: a.isPrimary || a.isDestructive
          ? ButtonVariant.filled
          : ButtonVariant.outlined,
      isDestructive: a.isDestructive,
      height: 44,
      onPressed: () {
        a.onPressed?.call();
        if (a.autoPop) {
          if (Navigator.of(context, rootNavigator: true).canPop()) {
            Navigator.of(context, rootNavigator: true).pop(a.result);
          }
        }
      },
    );
  }
}

