import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:vaultflow/common/widgets/layouts/constants.dart';
import 'package:vaultflow/common/widgets/controls/base/ui_control.dart';

/// Control for PIN code input with separate digit boxes.
/// Automatically focuses next field on digit entry and handles backspace.
class PinCodeControl extends UiControl {
  final ValueChanged<String>? onCompleted;
  final ValueChanged<String>? onChanged;
  final Color? color;
  final int length;
  final List<TextEditingController>? controllers;
  final List<FocusNode>? focusNodes;

  const PinCodeControl({
    super.key,
    required super.label,
    this.onCompleted,
    this.onChanged,
    this.color,
    this.length = 6,
    this.controllers,
    this.focusNodes,
    super.isEnabled,
    super.isDestructive,
  }) : super(wrapWithDecorator: false);

  @override
  Widget buildCore(BuildContext context) {
    return _PinCodeInputState(
      length: length,
      color: color,
      isEnabled: isEnabled,
      isDestructive: isDestructive,
      onCompleted: onCompleted,
      onChanged: onChanged,
      externalControllers: controllers,
      externalFocusNodes: focusNodes,
    );
  }
}

class _PinCodeInputState extends StatefulWidget {
  final int length;
  final Color? color;
  final bool isEnabled;
  final bool isDestructive;
  final ValueChanged<String>? onCompleted;
  final ValueChanged<String>? onChanged;
  final List<TextEditingController>? externalControllers;
  final List<FocusNode>? externalFocusNodes;

  const _PinCodeInputState({
    required this.length,
    this.color,
    required this.isEnabled,
    required this.isDestructive,
    this.onCompleted,
    this.onChanged,
    this.externalControllers,
    this.externalFocusNodes,
  });

  @override
  State<_PinCodeInputState> createState() => _PinCodeInputStateWidget();
}

class _PinCodeInputStateWidget extends State<_PinCodeInputState> {
  late List<TextEditingController> _controllers;
  late List<FocusNode> _focusNodes;
  bool _shouldDisposeControllers = false;
  bool _shouldDisposeFocusNodes = false;

  // Track last lengths for backspace detection
  final Map<TextEditingController, int> _lastLengths = {};
  final Map<TextEditingController, bool> _awaitingSecondBackspace = {};
  final Map<TextEditingController, Timer?> _awaitingTimers = {};

  @override
  void initState() {
    super.initState();

    // Use external controllers if provided, otherwise create new ones
    if (widget.externalControllers != null &&
        widget.externalControllers!.length == widget.length) {
      _controllers = widget.externalControllers!;
      _shouldDisposeControllers = false;
    } else {
      _controllers = List.generate(
        widget.length,
        (_) => TextEditingController(),
      );
      _shouldDisposeControllers = true;
    }

    // Use external focus nodes if provided, otherwise create new ones
    if (widget.externalFocusNodes != null &&
        widget.externalFocusNodes!.length == widget.length) {
      _focusNodes = widget.externalFocusNodes!;
      _shouldDisposeFocusNodes = false;
    } else {
      _focusNodes = List.generate(
        widget.length,
        (_) => FocusNode(),
      );
      _shouldDisposeFocusNodes = true;
    }

    // Initialize last lengths
    for (var ctrl in _controllers) {
      _lastLengths[ctrl] = 0;
    }

    // Auto-focus first field
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted && widget.isEnabled) {
        _focusNodes[0].requestFocus();
      }
    });
  }

  @override
  void dispose() {
    for (final t in _awaitingTimers.values) {
      t?.cancel();
    }
    if (_shouldDisposeControllers) {
      for (var controller in _controllers) {
        controller.dispose();
      }
    }
    if (_shouldDisposeFocusNodes) {
      for (var focusNode in _focusNodes) {
        focusNode.dispose();
      }
    }
    super.dispose();
  }

  String get _currentValue {
    return _controllers.map((c) => c.text).join();
  }

  void _onChanged(int index, String value) {
    final lastLen = _lastLengths[_controllers[index]] ?? 0;
    final newLen = value.length;
    _lastLengths[_controllers[index]] = newLen;

    if (value.isNotEmpty && newLen > lastLen) {
      // User entered a digit, move to next field
      if (index < widget.length - 1) {
        _focusNodes[index + 1].requestFocus();
      } else {
        // Last field, just unfocus (don't auto-submit)
        _focusNodes[index].unfocus();
      }
    } else if (lastLen == 1 && newLen == 0) {
      // Preparing for potential backspace to previous field
      _awaitingSecondBackspace[_controllers[index]] = true;
      _awaitingTimers[_controllers[index]]?.cancel();
      _awaitingTimers[_controllers[index]] =
          Timer(const Duration(seconds: 1), () {
        _awaitingSecondBackspace[_controllers[index]] = false;
      });
    }

    // Trigger onChange callback
    final code = _currentValue;
    widget.onChanged?.call(code);
  }

  void _handlePaste(int startIndex, String pastedDigits) {
    // Fill SUBSEQUENT fields (first digit is handled by the formatter for the current field)
    for (int i = 1;
        i < pastedDigits.length && (startIndex + i) < widget.length;
        i++) {
      _controllers[startIndex + i].text = pastedDigits[i];
      _lastLengths[_controllers[startIndex + i]] = 1;
    }

    // Also update the last length for the current field, as the formatter will update it
    if (pastedDigits.isNotEmpty) {
      _lastLengths[_controllers[startIndex]] = 1;
    }

    // Focus the next empty field or last field
    final nextIndex =
        (startIndex + pastedDigits.length).clamp(0, widget.length - 1);
    if (nextIndex < widget.length) {
      _focusNodes[nextIndex].requestFocus();
    }

    // Trigger onChange callback
    widget.onChanged?.call(_currentValue);
  }

  Widget _wrapWithKeyHandler({
    required Widget child,
    required int index,
  }) {
    return Focus(
      onKeyEvent: (node, event) {
        final controller = _controllers[index];

        if (event.logicalKey == LogicalKeyboardKey.backspace &&
            event is KeyDownEvent &&
            (_awaitingSecondBackspace[controller] ?? false) &&
            controller.text.isEmpty &&
            index > 0) {
          // Second backspace on empty field, move to previous
          _focusNodes[index - 1].requestFocus();
          _awaitingSecondBackspace[controller] = false;
          _awaitingTimers[controller]?.cancel();

          // Clear previous field's last character
          final prevCtrl = _controllers[index - 1];
          if (prevCtrl.text.isNotEmpty) {
            prevCtrl.text =
                prevCtrl.text.substring(0, prevCtrl.text.length - 1);
            prevCtrl.selection =
                TextSelection.collapsed(offset: prevCtrl.text.length);
            _lastLengths[prevCtrl] = prevCtrl.text.length;
          }
          return KeyEventResult.handled;
        }
        return KeyEventResult.ignored;
      },
      child: child,
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final baseColor = widget.color ?? cs.primary;
    final effectiveColor = widget.isDestructive
        ? cs.error
        : (widget.isEnabled ? baseColor : cs.onSurface.withValues(alpha: 0.4));

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: List.generate(widget.length, (index) {
            return Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: LayoutConstants.spacing4,
              ),
              child: SizedBox(
                width: 48, // 3:4 ratio (width:height)
                height: 64,
                child: _wrapWithKeyHandler(
                  index: index,
                  child: _buildDigitField(
                    context,
                    index,
                    effectiveColor,
                    cs,
                  ),
                ),
              ),
            );
          }),
        ),
      ],
    );
  }

  Widget _buildDigitField(
    BuildContext context,
    int index,
    Color effectiveColor,
    ColorScheme cs,
  ) {
    final r = BorderRadius.circular(LayoutConstants.radius16);

    return SizedBox(
      width: 48,
      height: 64,
      child: TextField(
        controller: _controllers[index],
        focusNode: _focusNodes[index],
        enabled: widget.isEnabled,
        keyboardType: TextInputType.number,
        textAlign: TextAlign.center,
        textAlignVertical: TextAlignVertical.center,
        // Removed maxLength: 1 to allow paste formatter to see full string
        cursorHeight: 24, // Centered cursor height
        cursorWidth: 2,
        style: const TextStyle(
          fontSize: 28,
          fontWeight: FontWeight.w600,
          height: 1.0,
        ),
        inputFormatters: [
          _PasteTextInputFormatter((pastedDigits) {
            _handlePaste(index, pastedDigits);
          }),
        ],
        decoration: InputDecoration(
          counterText: '',
          filled: true,
          fillColor: cs.surface,
          contentPadding: const EdgeInsets.symmetric(vertical: 16),
          border: OutlineInputBorder(
            borderRadius: r,
            borderSide: BorderSide(
              color: cs.outline.withValues(alpha: 0.3),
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
              color: effectiveColor,
              width: LayoutConstants.focusedBorderWidth,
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
        onChanged: (value) => _onChanged(index, value),
        onTap: () {
          // Select all on tap for easier re-entry
          if (_controllers[index].text.isNotEmpty) {
            _controllers[index].selection = TextSelection(
              baseOffset: 0,
              extentOffset: _controllers[index].text.length,
            );
          }
        },
        onSubmitted: (_) {
          if (index < widget.length - 1) {
            _focusNodes[index + 1].requestFocus();
          }
        },
      ),
    );
  }
}

/// Custom formatter to handle paste events with multiple digits
class _PasteTextInputFormatter extends TextInputFormatter {
  final Function(String) onPaste;

  _PasteTextInputFormatter(this.onPaste);

  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    // Detect paste (multiple characters inserted at once)
    if (newValue.text.length > 1) {
      final digits = newValue.text.replaceAll(RegExp(r'[^0-9]'), '');

      // Notify parent to handle the full paste across multiple fields
      if (digits.isNotEmpty) {
        onPaste(digits);

        // Return first digit for this field
        return TextEditingValue(
          text: digits[0],
          selection: const TextSelection.collapsed(offset: 1),
        );
      }

      return oldValue;
    }

    // Normal single character input
    if (newValue.text.isEmpty) {
      return newValue;
    }

    if (newValue.text.length == 1 &&
        RegExp(r'^[0-9]$').hasMatch(newValue.text)) {
      return newValue;
    }

    return oldValue;
  }
}
