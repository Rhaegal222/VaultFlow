import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

class TextControl extends UiControl {
  final TextEditingController controller;
  final String? placeholder;
  final FocusNode? focusNode;
  final FormFieldValidator<String>? validator;
  final TextInputType? keyboardType;
  final TextInputAction? textInputAction;
  final ValueChanged<String>? onChanged;
  final ValueChanged<String>? onFieldSubmitted;
  final bool readOnly;
  final bool obscureText;
  final Widget? prefixIcon;
  final Widget? suffixIcon;
  final Color? color;
  final List<String>? autofillHints;

  /// Se true, il campo si comporta come una textarea.
  /// - Se non specifichi `keyboardType`, verrà usato `TextInputType.multiline`.
  /// - Se non specifichi `textInputAction`, verrà usato `TextInputAction.newline`.
  /// - Per impostazione predefinita `minLines` = 4 (se non fornite) e `maxLines` = null (cresce liberamente),
  ///   a meno che non venga usato `expands`.
  final bool isTextarea;

  /// Numero minimo di righe visualizzate (usato quando `isTextarea == true` e `expands == false`).
  final int? minLines;

  /// Numero massimo di righe (se null, il campo può crescere verticalmente).
  final int? maxLines;

  /// Numero massimo di caratteri ammessi.
  final int? maxLength;

  /// Modalità di validazione automatica.
  final AutovalidateMode? autovalidateMode;

  /// Se true, il campo si espande per riempire lo spazio disponibile verticalmente.
  /// In questo caso Flutter richiede `minLines == null` e `maxLines == null`.
  final bool expands;

  const TextControl({
    super.key,
    required super.label,
    required this.controller,
    this.placeholder,
    this.focusNode,
    this.validator,
    this.keyboardType,
    this.textInputAction,
    this.onChanged,
    this.onFieldSubmitted,
    this.readOnly = false,
    this.obscureText = false,
    this.prefixIcon,
    this.suffixIcon,
    this.color,
    this.autofillHints,
    this.isTextarea = false,
    this.minLines,
    this.maxLines,
    this.maxLength,
    this.autovalidateMode,
    this.expands = false,
    super.isEnabled,
    super.isDestructive,
    super.size,
  }) : super(wrapWithDecorator: false);

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final r = BorderRadius.circular(LayoutConstants.radius16);
    final baseColor = color ?? Colors.grey;
    final effectiveColor = isDestructive
        ? cs.error
        : (isEnabled ? baseColor : cs.onSurface.withValues(alpha: 0.4));

    final finalPrefixIcon = prefixIcon != null
        ? Padding(
            padding: const EdgeInsets.all(12),
            child: IconTheme(
              data: IconThemeData(size: 24, color: effectiveColor),
              child: prefixIcon!,
            ),
          )
        : null;

    // Se isTextarea è true e l'utente non ha specificato i parametri,
    // usiamo default sensati per un campo multilinea.
    final bool useObscure = isTextarea
        ? false
        : obscureText; // in textarea l'offuscamento non ha senso

    // Keyboard type e action predefiniti per textarea
    final TextInputType effectiveKeyboardType = keyboardType ??
        (isTextarea ? TextInputType.multiline : TextInputType.text);

    final TextInputAction? effectiveTextInputAction =
        textInputAction ?? (isTextarea ? TextInputAction.newline : null);

    // Regole per lines/expands:
    // - Se expands è true, minLines/maxLines devono essere null.
    // - Se isTextarea è true e expands è false, di default minLines=4, maxLines=null.
    final bool effectiveExpands = expands && isTextarea;
    final int? effectiveMinLines =
        effectiveExpands ? null : (isTextarea ? (minLines ?? 4) : null);
    final int? effectiveMaxLines =
        effectiveExpands ? null : (isTextarea ? (maxLines) : 1);

    // Padding verticale più contenuto in modalità textarea per migliorare densità
    final double verticalPadding = isTextarea ? 16 : 12;

    return TextFormField(
      controller: controller,
      focusNode: focusNode,
      validator: validator,
      autovalidateMode: autovalidateMode,
      readOnly: readOnly || !isEnabled,
      obscureText: useObscure,
      keyboardType: effectiveKeyboardType,
      textInputAction: effectiveTextInputAction,
      onChanged: onChanged,
      onFieldSubmitted: onFieldSubmitted,
      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w500),
      minLines: effectiveMinLines,
      maxLines: effectiveMaxLines,
      maxLength: maxLength,
      expands: effectiveExpands,
      autofillHints: autofillHints,
      decoration: InputDecoration(
        labelText: label,
        hintText: placeholder,
        prefixIcon: finalPrefixIcon,
        suffixIcon: suffixIcon,
        filled: true,
        fillColor: cs.surface,
        contentPadding: EdgeInsets.symmetric(
          horizontal: 16,
          vertical: verticalPadding,
        ),
        border: OutlineInputBorder(
          borderRadius: r,
          borderSide: BorderSide(
            color: cs.outlineVariant.withValues(alpha: 0.5),
            width: LayoutConstants.borderWidth,
          ),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: r,
          borderSide: BorderSide(
            color: cs.outline.withValues(alpha: 0.3),
            width: LayoutConstants.borderWidth,
          ),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: r,
          borderSide: BorderSide(
            color: cs.primary,
            width: LayoutConstants.focusedBorderWidth,
          ),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: r,
          borderSide: BorderSide(
            color: cs.error,
            width: LayoutConstants.borderWidth,
          ),
        ),
        disabledBorder: OutlineInputBorder(
          borderRadius: r,
          borderSide: BorderSide(
            color: cs.outline.withValues(alpha: 0.15),
            width: LayoutConstants.borderWidth,
          ),
        ),
      ),
    );
  }
}

