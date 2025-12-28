// lib/core/ui/controls/dialogs/message_dialog_body.dart

import 'package:flutter/material.dart';

class MessageDialogBody extends StatelessWidget {
  final dynamic title;
  final dynamic message;
  final IconData? icon;
  final Color? iconColor;

  const MessageDialogBody({
    super.key,
    this.title,
    this.message,
    this.icon,
    this.iconColor,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (icon != null) ...[
          _iconContainer(icon: icon!, color: iconColor ?? cs.primary),
          const SizedBox(height: 16),
        ],
        if (title != null) ...[
          _buildRich(title, _titleStyle(cs), TextAlign.center),
          const SizedBox(height: 8),
        ],
        if (message != null)
          _buildRich(message, _messageStyle(cs), TextAlign.center),
      ],
    );
  }

  // Accetta String | Widget | InlineSpan | List<InlineSpan>
  Widget _buildRich(dynamic value, TextStyle style, TextAlign align) {
    if (value is Widget) return value;
    if (value is List<InlineSpan>) {
      return RichText(
        textAlign: align,
        text: TextSpan(style: style, children: value),
      );
    }
    if (value is InlineSpan) {
      return RichText(
        textAlign: align,
        text: TextSpan(style: style, children: [value]),
      );
    }
    return Text(value.toString(), style: style, textAlign: align);
  }

  Widget _iconContainer({required IconData icon, required Color color}) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: color.withValues(alpha: 0.1),
      ),
      child: Icon(icon, color: color, size: 28),
    );
  }

  TextStyle _titleStyle(ColorScheme cs) {
    return TextStyle(
      fontSize: 18,
      fontWeight: FontWeight.w600,
      color: cs.onSurface,
    );
  }

  TextStyle _messageStyle(ColorScheme cs) {
    return TextStyle(
      fontSize: 14,
      color: cs.onSurfaceVariant,
      height: 1.4,
    );
  }
}
