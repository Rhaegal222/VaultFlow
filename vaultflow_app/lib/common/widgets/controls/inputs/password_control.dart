// lib/core/ui/controls/inputs/password_control.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/text_control.dart';

class PasswordControl extends StatefulWidget {
  final TextEditingController controller;
  final String label;
  final String? placeholder;
  final FocusNode? focusNode;
  final FormFieldValidator<String>? validator;
  final ValueChanged<String>? onFieldSubmitted;
  final ValueChanged<String>? onChanged;
  final bool isEnabled;
  final bool isDestructive;
  final bool showEye;
  final Widget? prefixIcon;
  final Color? color;
  final List<String>? autofillHints;

  const PasswordControl({
    super.key,
    required this.controller,
    required this.label,
    this.placeholder,
    this.focusNode,
    this.validator,
    this.onFieldSubmitted,
    this.onChanged,
    this.isEnabled = true,
    this.isDestructive = false,
    this.showEye = true,
    this.prefixIcon,
    this.color,
    this.autofillHints = const [AutofillHints.password],
  });

  @override
  State<PasswordControl> createState() => _PasswordControlState();
}

class _PasswordControlState extends State<PasswordControl> {
  bool _obscureText = true;

  void _toggleObscure() {
    setState(() => _obscureText = !_obscureText);
  }

  @override
  Widget build(BuildContext context) {
    return TextControl(
      label: widget.label,
      placeholder: widget.placeholder,
      controller: widget.controller,
      focusNode: widget.focusNode,
      validator: widget.validator,
      onFieldSubmitted: widget.onFieldSubmitted,
      onChanged: widget.onChanged,
      isEnabled: widget.isEnabled,
      isDestructive: widget.isDestructive,
      obscureText: _obscureText,
      color: widget.color,
      keyboardType: TextInputType.visiblePassword,
      autofillHints: widget.autofillHints,
      prefixIcon: widget.prefixIcon ??
          Icon(PhosphorIcons.lockKey(PhosphorIconsStyle.light)),
      suffixIcon: widget.showEye ? _buildEyeIcon() : null,
    );
  }

  Widget _buildEyeIcon() {
    return IconButton(
      icon: Icon(
        _obscureText
            ? PhosphorIcons.eyeSlash(PhosphorIconsStyle.light)
            : PhosphorIcons.eye(PhosphorIconsStyle.light),
        size: 20,
      ),
      onPressed: widget.isEnabled ? _toggleObscure : null,
      splashRadius: 18,
      tooltip: _obscureText ? 'Mostra password' : 'Nascondi password',
    );
  }
}

