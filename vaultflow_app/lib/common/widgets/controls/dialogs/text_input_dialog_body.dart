// lib/core/ui/controls/dialogs/text_input_dialog_body.dart

import 'package:flutter/material.dart';

class TextInputDialogBody extends StatefulWidget {
  final String? message;
  final String? title;
  final String? hintText;
  final String? initialValue;
  final IconData? icon;
  final Color? iconColor;
  final TextInputType keyboardType;
  final int? maxLength;
  final int maxLines;
  final bool obscureText;
  final String? Function(String?)? validator;

  const TextInputDialogBody({
    super.key,
    required this.message,
    this.title,
    this.hintText,
    this.initialValue,
    this.icon,
    this.iconColor,
    required this.keyboardType,
    this.maxLength,
    required this.maxLines,
    required this.obscureText,
    this.validator,
  });

  @override
  TextInputDialogBodyState createState() => TextInputDialogBodyState();
}

class TextInputDialogBodyState extends State<TextInputDialogBody> {
  late final TextEditingController _textController;
  final _formKey = GlobalKey<FormState>();
  late final FocusNode _focusNode;

  @override
  void initState() {
    super.initState();
    _textController = TextEditingController(text: widget.initialValue);
    _focusNode = FocusNode();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _focusNode.requestFocus();
    });
  }

  @override
  void dispose() {
    _textController.dispose();
    _focusNode.dispose();
    super.dispose();
  }

  /// Valida e, se valido, restituisce il testo; altrimenti null.
  String? submit() {
    if (_formKey.currentState?.validate() ?? false) {
      return _textController.text;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    return Form(
      key: _formKey,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (widget.icon != null) ...[
            _buildIconContainer(
              icon: widget.icon!,
              color: widget.iconColor ?? cs.primary,
            ),
            const SizedBox(height: 16),
          ],
          if (widget.title != null) ...[
            Text(widget.title!, style: _getTitleStyle(cs)),
            const SizedBox(height: 8),
          ],
          if (widget.message != null) ...[
            Text(
              widget.message!,
              style: _getMessageStyle(cs),
            ),
            const SizedBox(height: 8),
          ],
          TextFormField(
            controller: _textController,
            focusNode: _focusNode,
            keyboardType: widget.keyboardType,
            maxLength: widget.maxLength,
            maxLines: widget.maxLines,
            obscureText: widget.obscureText,
            decoration: InputDecoration(
              hintText: widget.hintText,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
              ),
              filled: true,
              fillColor: cs.surfaceContainerLow,
            ),
            validator: widget.validator,
          ),
        ],
      ),
    );
  }

  Widget _buildIconContainer({required IconData icon, required Color color}) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: color.withValues(alpha: 0.1),
      ),
      child: Icon(icon, color: color, size: 28),
    );
  }

  TextStyle _getTitleStyle(ColorScheme colorScheme) {
    return TextStyle(
      fontSize: 18,
      fontWeight: FontWeight.w600,
      color: colorScheme.onSurface,
    );
  }

  TextStyle _getMessageStyle(ColorScheme colorScheme) {
    return TextStyle(
      fontSize: 14,
      color: colorScheme.onSurfaceVariant,
      height: 1.4,
    );
  }
}
