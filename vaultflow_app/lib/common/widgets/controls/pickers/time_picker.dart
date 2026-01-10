import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';

/// Enum per le diverse viste del time picker.
enum TimePickerView { clock, manualInput }

/// Un selettore orario custom che rispetta il formato 12/24h di sistema.
/// Offre sia la vista "orologio" con wheel selector sia l'input manuale.
class TimePicker extends StatefulWidget {
  final TimeOfDay initialTime;
  final TimePickerView initialView;

  const TimePicker({
    super.key,
    required this.initialTime,
    this.initialView = TimePickerView.manualInput,
  });

  @override
  State<TimePicker> createState() => _TimePickerState();
}

class _TimePickerState extends State<TimePicker> {
  late TimeOfDay _selectedTime;
  late TimePickerView _currentView;

  // Controller per ore e minuti
  late final TextEditingController _hourController;
  late final TextEditingController _minuteController;

  // Focus nodes
  late final FocusNode _hourFocus;
  late final FocusNode _minuteFocus;

  // Validazione input manuale
  bool _isManualInputValid = true;
  String? _manualInputErrorMessage;

  // Gestione "doppio backspace"
  final Map<TextEditingController, int> _lastLengths = {};
  final Map<TextEditingController, bool> _awaitingSecondBackspace = {};
  final Map<TextEditingController, Timer?> _awaitingTimers = {};

  late bool _use24h;

  @override
  void initState() {
    super.initState();
    _selectedTime = widget.initialTime;
    _currentView = widget.initialView;
    _hourController = TextEditingController();
    _minuteController = TextEditingController();
    _hourFocus = FocusNode();
    _minuteFocus = FocusNode();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _use24h = MediaQuery.of(context).alwaysUse24HourFormat;
    _updateControllersFromSelectedTime();
  }

  @override
  void dispose() {
    for (final t in _awaitingTimers.values) {
      t?.cancel();
    }
    _hourController.dispose();
    _minuteController.dispose();
    _hourFocus.dispose();
    _minuteFocus.dispose();
    super.dispose();
  }

  void _updateControllersFromSelectedTime() {
    final use24 = _use24h;
    final hour = use24 ? _selectedTime.hour : _selectedTime.hourOfPeriod;
    final minute = _selectedTime.minute;
    _hourController.text =
        (use24 ? hour : (hour == 0 ? 12 : hour)).toString().padLeft(2, '0');
    _minuteController.text = minute.toString().padLeft(2, '0');
    _lastLengths[_hourController] = _hourController.text.length;
    _lastLengths[_minuteController] = _minuteController.text.length;
  }

  ({bool isValid, String? errorMessage}) _validateManualInput() {
    final hourText = _hourController.text;
    final minuteText = _minuteController.text;
    if (hourText.isEmpty || minuteText.isEmpty) {
      return (isValid: false, errorMessage: null);
    }

    try {
      final hour = int.parse(hourText);
      final minute = int.parse(minuteText);
      if (minute < 0 || minute > 59) {
        return (isValid: false, errorMessage: 'Minuti non validi');
      }

      if (_use24h) {
        if (hour < 0 || hour > 23) {
          return (isValid: false, errorMessage: 'Ora non valida');
        }
      } else {
        if (hour < 1 || hour > 12) {
          return (isValid: false, errorMessage: 'Ora non valida');
        }
      }
      return (isValid: true, errorMessage: null);
    } catch (_) {
      return (isValid: false, errorMessage: 'Formato non valido');
    }
  }

  void _updateSelectedTime() {
    final validation = _validateManualInput();
    setState(() {
      _isManualInputValid = validation.isValid;
      _manualInputErrorMessage = validation.errorMessage;
    });
    if (!validation.isValid) return;

    try {
      var hour = int.parse(_hourController.text);
      final minute = int.parse(_minuteController.text);

      if (!_use24h) {
        final isPm = _selectedTime.period == DayPeriod.pm;
        if (isPm && hour != 12) {
          hour += 12;
        } else if (!isPm && hour == 12) {
          hour = 0;
        }
      }

      setState(() {
        _selectedTime = TimeOfDay(hour: hour, minute: minute);
      });
    } catch (_) {}
  }

  void _handleFieldComplete(
      String value, TextEditingController current, FocusNode? nextFocus) {
    if (current == _hourController && value.length == 2) {
      nextFocus?.requestFocus();
    } else if (current == _minuteController && value.length == 2) {
      nextFocus?.unfocus();
    }
    _updateSelectedTime();
  }

  void _handleBackspace(
      TextEditingController current, FocusNode? previousFocus) {
    final lastLen = _lastLengths[current] ?? 0;
    final newLen = current.text.length;

    _lastLengths[current] = newLen;

    if (lastLen == 1 && newLen == 0) {
      _awaitingSecondBackspace[current] = true;
      _awaitingTimers[current]?.cancel();
      _awaitingTimers[current] = Timer(const Duration(seconds: 1), () {
        _awaitingSecondBackspace[current] = false;
      });
    }
  }

  Widget _wrapWithKeyHandler({
    required Widget child,
    required TextEditingController controller,
    required FocusNode? previousFocus,
  }) {
    return Focus(
      onKeyEvent: (node, event) {
        if (event.logicalKey == LogicalKeyboardKey.backspace &&
            event is KeyDownEvent &&
            (_awaitingSecondBackspace[controller] ?? false) &&
            controller.text.isEmpty) {
          previousFocus?.requestFocus();
          _awaitingSecondBackspace[controller] = false;
          _awaitingTimers[controller]?.cancel();

          final prevCtrl =
              (controller == _minuteController) ? _hourController : null;
          if (prevCtrl != null && prevCtrl.text.isNotEmpty) {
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

  void _toggleMode() {
    setState(() {
      if (_currentView == TimePickerView.manualInput) {
        _updateSelectedTime();
        _currentView = TimePickerView.clock;
      } else {
        _updateControllersFromSelectedTime();
        _isManualInputValid = true;
        _manualInputErrorMessage = null;
        _currentView = TimePickerView.manualInput;
      }
    });
  }

  bool get _canConfirm =>
      _currentView != TimePickerView.manualInput || _isManualInputValid;

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            _buildHeader(context),
            const SizedBox(height: 16),
            AnimatedSwitcher(
              duration: const Duration(milliseconds: 300),
              transitionBuilder: (child, animation) => FadeTransition(
                opacity: animation,
                child: ScaleTransition(scale: animation, child: child),
              ),
              child: _currentView == TimePickerView.manualInput
                  ? _buildManualInputView(context)
                  : _buildClock(context),
            ),
            const SizedBox(height: 24),
            _buildActions(context),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext ctx) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          'Seleziona orario',
          style: tt.titleLarge?.copyWith(
            fontWeight: FontWeight.bold,
            color: cs.onSurface,
          ),
        ),
        IconButton(
          onPressed: _toggleMode,
          icon: Icon(
            _currentView == TimePickerView.manualInput
                ? PhosphorIcons.clock(PhosphorIconsStyle.light)
                : PhosphorIcons.pencilSimple(PhosphorIconsStyle.light),
            color: cs.primary,
            size: 24,
          ),
          style: IconButton.styleFrom(
            backgroundColor: cs.primary.withValues(alpha: 0.1),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildManualInputView(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Column(
      key: const ValueKey('manual-input'),
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              // Ora
              _buildTextField(
                label: 'Ora',
                hint: 'HH',
                controller: _hourController,
                focusNode: _hourFocus,
                autofocus: true,
                nextFocus: _minuteFocus,
                formatter: _HourInputFormatter(use24HourFormat: _use24h),
              ),
              // Separatore ":"
              Padding(
                padding: const EdgeInsets.only(left: 8, right: 8),
                child: Text(':', style: tt.headlineSmall),
              ),
              // Minuti
              _wrapWithKeyHandler(
                controller: _minuteController,
                previousFocus: _hourFocus,
                child: _buildTextField(
                  label: 'Minuti',
                  hint: 'mm',
                  controller: _minuteController,
                  focusNode: _minuteFocus,
                  previousFocus: _hourFocus,
                  formatter: _MinuteInputFormatter(),
                ),
              ),
              // AM/PM toggle (solo formato 12h)
              if (!_use24h) ...[
                const SizedBox(width: 16),
                Padding(
                  padding: const EdgeInsets.only(top: 0),
                  child: _amPmToggle(context),
                ),
              ],
            ],
          ),
        ),
        // Messaggio di errore
        if (_manualInputErrorMessage != null) ...[
          const SizedBox(height: 8),
          Text(
            _manualInputErrorMessage!,
            style: tt.bodySmall?.copyWith(color: cs.error),
          ),
        ],
      ],
    );
  }

  Widget _buildTextField({
    required String label,
    required String hint,
    required TextEditingController controller,
    required FocusNode focusNode,
    required TextInputFormatter formatter,
    bool autofocus = false,
    FocusNode? nextFocus,
    FocusNode? previousFocus,
  }) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final borderSide = BorderSide(
      color: cs.outlineVariant.withValues(alpha: 0.5),
      width: 1,
    );
    final errorBorderSide = BorderSide(
      color: cs.error,
      width: 1,
    );
    final focusedBorderSide = BorderSide(
      color: cs.primary,
      width: 2,
    );
    final radius = BorderRadius.circular(12);

    return SizedBox(
      width: 90,
      child: TextField(
        controller: controller,
        focusNode: focusNode,
        autofocus: autofocus,
        textAlign: TextAlign.center,
        style: tt.headlineSmall,
        decoration: InputDecoration(
          labelText: label,
          hintText: hint,
          isDense: true,
          filled: true,
          fillColor: cs.surface,
          contentPadding:
              const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          border:
              OutlineInputBorder(borderRadius: radius, borderSide: borderSide),
          enabledBorder:
              OutlineInputBorder(borderRadius: radius, borderSide: borderSide),
          focusedBorder: OutlineInputBorder(
              borderRadius: radius, borderSide: focusedBorderSide),
          errorBorder: OutlineInputBorder(
              borderRadius: radius, borderSide: errorBorderSide),
          focusedErrorBorder: OutlineInputBorder(
              borderRadius: radius, borderSide: errorBorderSide),
        ),
        keyboardType: TextInputType.number,
        inputFormatters: [
          FilteringTextInputFormatter.digitsOnly,
          LengthLimitingTextInputFormatter(2),
          formatter,
        ],
        onChanged: (value) {
          _handleFieldComplete(value, controller, nextFocus);
          if (previousFocus != null) {
            _handleBackspace(controller, previousFocus);
          }
        },
      ),
    );
  }

  Widget _amPmToggle(BuildContext ctx) {
    final cs = Theme.of(ctx).colorScheme;
    final isAm = _selectedTime.period == DayPeriod.am;
    return ToggleButtons(
      direction: Axis.vertical,
      isSelected: [isAm, !isAm],
      onPressed: (i) {
        setState(() {
          final hour = _selectedTime.hour;
          final newHour = (i == 0)
              ? (hour >= 12 ? hour - 12 : hour)
              : (hour < 12 ? hour + 12 : hour);
          _selectedTime = _selectedTime.replacing(hour: newHour);
          _updateControllersFromSelectedTime();
        });
      },
      borderRadius: BorderRadius.circular(12),
      selectedColor: cs.onPrimary,
      fillColor: cs.primary,
      color: cs.onSurfaceVariant,
      constraints: const BoxConstraints(minWidth: 50, minHeight: 40),
      children: const [Text('AM'), Text('PM')],
    );
  }

  Widget _buildClock(BuildContext ctx) {
    final use24 = _use24h;
    return Row(
      key: const ValueKey('clock'),
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        _buildSpinner(
          ctx,
          value: use24 ? _selectedTime.hour : _selectedTime.hourOfPeriod,
          max: use24 ? 24 : 12,
          isHour: true,
          use24: use24,
          onChanged: (val) {
            setState(() {
              final pm = !use24 && _selectedTime.period == DayPeriod.pm;
              final hour = use24
                  ? val
                  : pm
                      ? (val == 12 ? 12 : val + 12)
                      : (val == 12 ? 0 : val);
              _selectedTime = _selectedTime.replacing(hour: hour);
            });
          },
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: Text(
            ':',
            style: Theme.of(ctx)
                .textTheme
                .headlineMedium
                ?.copyWith(fontWeight: FontWeight.bold),
          ),
        ),
        _buildSpinner(
          ctx,
          value: _selectedTime.minute,
          max: 60,
          onChanged: (m) => setState(
              () => _selectedTime = _selectedTime.replacing(minute: m)),
        ),
        if (!use24) ...[const SizedBox(width: 20), _amPmToggle(ctx)],
      ],
    );
  }

  Widget _buildSpinner(
    BuildContext ctx, {
    required int value,
    required int max,
    required ValueChanged<int> onChanged,
    bool isHour = false,
    bool use24 = true,
  }) {
    final cs = Theme.of(ctx).colorScheme;
    final tt = Theme.of(ctx).textTheme;
    final initialItem =
        isHour && !use24 ? (value == 12 ? 11 : value - 1) : value;
    final controller = FixedExtentScrollController(initialItem: initialItem);

    return Container(
      width: 80,
      height: 150,
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: cs.surface,
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
          width: 1.25,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Stack(
        alignment: Alignment.center,
        children: [
          ListWheelScrollView.useDelegate(
            controller: controller,
            itemExtent: 50,
            physics: const FixedExtentScrollPhysics(),
            onSelectedItemChanged: (index) {
              HapticFeedback.lightImpact();
              int newValue;
              if (isHour && !use24) {
                newValue = (index == 11) ? 12 : index + 1;
              } else {
                newValue = index;
              }
              onChanged(newValue);
            },
            perspective: 0.005,
            useMagnifier: true,
            magnification: 1.2,
            childDelegate: ListWheelChildBuilderDelegate(
              childCount: max,
              builder: (context, index) {
                final isSelected = index == controller.selectedItem;
                String text;
                if (isHour && !use24) {
                  text = ((index == 11) ? 12 : index + 1).toString();
                } else {
                  text = index.toString().padLeft(2, '0');
                }

                return Center(
                  child: Text(
                    text,
                    style: tt.headlineSmall?.copyWith(
                      fontWeight:
                          isSelected ? FontWeight.bold : FontWeight.normal,
                      color: isSelected ? cs.primary : cs.onSurfaceVariant,
                    ),
                  ),
                );
              },
            ),
          ),
          IgnorePointer(
            child: Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [
                    cs.surfaceContainer,
                    cs.surfaceContainer.withValues(alpha: 0.0),
                    cs.surfaceContainer.withValues(alpha: 0.0),
                    cs.surfaceContainer,
                  ],
                  stops: const [0.0, 0.35, 0.65, 1.0],
                ),
              ),
            ),
          ),
          IgnorePointer(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 8.0),
              child: Column(
                children: [
                  const Spacer(flex: 2),
                  Divider(
                    color: cs.outline.withValues(alpha: 0.5),
                    thickness: 1.5,
                  ),
                  const Spacer(flex: 3),
                  Divider(
                    color: cs.outline.withValues(alpha: 0.5),
                    thickness: 1.5,
                  ),
                  const Spacer(flex: 2),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildActions(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: ControlButton(
            label: 'Annulla',
            variant: ButtonVariant.outlined,
            height: 44,
            onPressed: () => Navigator.of(context).pop(null),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: ControlButton(
            label: 'Conferma',
            variant: ButtonVariant.filled,
            height: 44,
            onPressed: _canConfirm
                ? () {
                    final h = _selectedTime.hour > 23 ? 23 : _selectedTime.hour;
                    final m =
                        _selectedTime.minute > 59 ? 59 : _selectedTime.minute;
                    final result = _selectedTime.replacing(hour: h, minute: m);
                    Navigator.of(context).pop(result);
                  }
                : null,
          ),
        ),
      ],
    );
  }
}

class _HourInputFormatter extends TextInputFormatter {
  final bool use24HourFormat;
  _HourInputFormatter({required this.use24HourFormat});

  @override
  TextEditingValue formatEditUpdate(
      TextEditingValue oldValue, TextEditingValue newValue) {
    if (newValue.text.isEmpty) return newValue;
    final value = int.tryParse(newValue.text);
    if (value == null) return oldValue;
    final max = use24HourFormat ? 23 : 12;
    if (value > max) return oldValue;
    if (!use24HourFormat && value < 1 && newValue.text.isNotEmpty) {
      return oldValue;
    }
    return newValue;
  }
}

class _MinuteInputFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
      TextEditingValue oldValue, TextEditingValue newValue) {
    if (newValue.text.isEmpty) return newValue;
    final value = int.tryParse(newValue.text);
    if (value == null) return oldValue;
    if (value > 59) return oldValue;
    return newValue;
  }
}

