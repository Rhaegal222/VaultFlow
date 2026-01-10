// lib/core/ui/controls/offcanvas.dart

import 'package:flutter/material.dart';

enum OffcanvasPosition { left, right }

class ControlOffcanvas {
  static Future<T?> show<T>({
    required BuildContext context,
    required Widget child, // contenuto SOTTO l’header
    String? title,
    Widget? titleWidget,
    OffcanvasPosition position = OffcanvasPosition.right,
    double widthFactor = 0.8,
    bool isFullWidth = false,
    bool barrierDismissible = true,
    Color? barrierColor = Colors.black54,
    Duration transitionDuration = const Duration(milliseconds: 300),
    Color? backgroundColor,
    TextStyle? titleTextStyle,
    EdgeInsetsGeometry contentPadding =
        const EdgeInsets.symmetric(horizontal: 16),
    EdgeInsetsGeometry headerPadding =
        const EdgeInsets.symmetric(horizontal: 16),
    IconData closeIcon = Icons.close,
  }) {
    final finalWidthFactor = isFullWidth ? 1.0 : widthFactor;

    return showGeneralDialog<T>(
      context: context,
      barrierDismissible: barrierDismissible,
      barrierLabel: 'Offcanvas',
      barrierColor: barrierColor ?? Colors.black54,
      transitionDuration: transitionDuration,
      pageBuilder: (_, __, ___) => const SizedBox.shrink(),
      transitionBuilder: (dialogContext, animation, _, __) {
        final alignment = position == OffcanvasPosition.right
            ? Alignment.centerRight
            : Alignment.centerLeft;

        final offset = position == OffcanvasPosition.right
            ? const Offset(1.0, 0.0)
            : const Offset(-1.0, 0.0);

        final theme = Theme.of(dialogContext);
        final bg = backgroundColor ?? theme.colorScheme.surface;
        final textStyle = titleTextStyle ??
            theme.textTheme.headlineSmall
                ?.copyWith(fontWeight: FontWeight.bold);

        return SlideTransition(
          position: Tween<Offset>(
            begin: offset,
            end: Offset.zero,
          ).animate(animation),
          child: Align(
            alignment: alignment,
            child: FractionallySizedBox(
              widthFactor: finalWidthFactor.clamp(0.1, 1.0),
              heightFactor: 1.0,
              child: Material(
                color: bg,
                child: SafeArea(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // HEADER: titolo + icona chiusura allineati
                      Padding(
                        padding: headerPadding,
                        child: Row(
                          children: [
                            Expanded(
                              child: DefaultTextStyle(
                                style: textStyle ?? const TextStyle(),
                                overflow: TextOverflow.ellipsis,
                                child: titleWidget ??
                                    (title != null
                                        ? Text(title)
                                        : const SizedBox.shrink()),
                              ),
                            ),
                            IconButton(
                              icon: Icon(
                                closeIcon,
                                color: theme.colorScheme.onSurface,
                              ),
                              onPressed: () => Navigator.of(dialogContext,
                                      rootNavigator: true)
                                  .pop(),
                            ),
                          ],
                        ),
                      ),
                      Expanded(
                        child: Padding(
                          padding: contentPadding,
                          child: child,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}
