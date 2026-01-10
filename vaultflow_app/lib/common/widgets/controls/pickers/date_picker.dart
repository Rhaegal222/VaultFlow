import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';

enum DatePickerView { calendar, manualInput, year }

class DatePicker extends StatefulWidget {
  /// Se true, disabilita tutte le date antecedenti a DateTime.now().
  final bool futureOnly;

  /// Vista da mostrare all'apertura (default: manualInput)
  final DatePickerView initialView;

  /// Data iniziale
  final DateTime initialDate;

  const DatePicker({
    super.key,
    required this.initialDate,
    this.initialView = DatePickerView.manualInput,
    this.futureOnly = false,
  });

  @override
  State<DatePicker> createState() => _DatePickerState();
}

class _DatePickerState extends State<DatePicker> {
  late DateTime _selectedDate;
  late DateTime _displayedMonth;

  // Controller per giorno, mese e anno
  late final TextEditingController _dayController;
  late final TextEditingController _monthController;
  late final TextEditingController _yearController;

  // Focus nodes
  late final FocusNode _dayFocus;
  late final FocusNode _monthFocus;
  late final FocusNode _yearFocus;

  ScrollController? _yearScrollController;

  /// Vista corrente
  late DatePickerView _currentView;

  /// Validazione input manuale
  bool _isManualInputValid = true;
  String? _manualInputErrorMessage;

  /// Traccia l'ultima lunghezza nota dei campi (per capire se stiamo passando 1 -> 0)
  final Map<TextEditingController, int> _lastLengths = {};

  /// Gestione “doppio backspace”
  final Map<TextEditingController, bool> _awaitingSecondBackspace = {};
  final Map<TextEditingController, Timer?> _awaitingTimers = {};

  final int _startYear = 1900;
  final int _endYear = 2222;

  static const List<String> kMonthNames = [
    'Gennaio',
    'Febbraio',
    'Marzo',
    'Aprile',
    'Maggio',
    'Giugno',
    'Luglio',
    'Agosto',
    'Settembre',
    'Ottobre',
    'Novembre',
    'Dicembre',
  ];

  @override
  void initState() {
    super.initState();

    _selectedDate = widget.initialDate;

    // 1) Controller
    _dayController = TextEditingController(
      text: _selectedDate.day.toString().padLeft(2, '0'),
    );
    _monthController = TextEditingController(
      text: _selectedDate.month.toString().padLeft(2, '0'),
    );
    _yearController = TextEditingController(
      text: _selectedDate.year.toString(),
    );

    // 2) Tracking lunghezze
    _lastLengths[_dayController] = _dayController.text.length;
    _lastLengths[_monthController] = _monthController.text.length;
    _lastLengths[_yearController] = _yearController.text.length;

    // 3) Mese mostrato
    _displayedMonth = DateTime(
      widget.initialDate.year,
      widget.initialDate.month,
    );

    // Focus
    _dayFocus = FocusNode();
    _monthFocus = FocusNode();
    _yearFocus = FocusNode();

    // Vista iniziale
    _currentView = widget.initialView;
  }

  @override
  void dispose() {
    // Timer cleanup
    for (final t in _awaitingTimers.values) {
      t?.cancel();
    }

    _dayController.dispose();
    _monthController.dispose();
    _yearController.dispose();
    _dayFocus.dispose();
    _monthFocus.dispose();
    _yearFocus.dispose();
    _yearScrollController?.dispose();
    super.dispose();
  }

  bool get _futureOnly => widget.futureOnly;
  DateTime get _today => DateTime.now();

  bool _isBeforeToday(DateTime d) {
    final justDate = DateTime(d.year, d.month, d.day);
    final todayDate = DateTime(_today.year, _today.month, _today.day);
    return justDate.isBefore(todayDate);
  }

  ({bool isValid, String? errorMessage}) _validateManualInput() {
    final dayText = _dayController.text;
    final monthText = _monthController.text;
    final yearText = _yearController.text;

    if (dayText.isEmpty || monthText.isEmpty || yearText.isEmpty) {
      return (isValid: false, errorMessage: null);
    }

    try {
      final day = int.parse(dayText);
      final month = int.parse(monthText);
      final year = int.parse(yearText);

      if (day < 1 || day > 31) {
        return (isValid: false, errorMessage: 'Giorno non valido');
      }
      if (month < 1 || month > 12) {
        return (isValid: false, errorMessage: 'Mese non valido');
      }
      if (year < _startYear || year > _endYear) {
        return (isValid: false, errorMessage: 'Anno non valido');
      }

      final date = DateTime(year, month, day);
      if (date.day != day || date.month != month || date.year != year) {
        return (isValid: false, errorMessage: 'Data non valida');
      }

      if (_futureOnly && _isBeforeToday(date)) {
        return (
          isValid: false,
          errorMessage: 'Non puoi selezionare una data passata',
        );
      }

      return (isValid: true, errorMessage: null);
    } catch (_) {
      return (isValid: false, errorMessage: 'Formato non valido');
    }
  }

  void _updateSelectedDate() {
    final validation = _validateManualInput();
    setState(() {
      _isManualInputValid = validation.isValid;
      _manualInputErrorMessage = validation.errorMessage;
    });

    if (!validation.isValid) return;

    try {
      final day = int.parse(_dayController.text);
      final month = int.parse(_monthController.text);
      final year = int.parse(_yearController.text);
      final date = DateTime(year, month, day);

      setState(() {
        _selectedDate = date;
        _displayedMonth = DateTime(date.year, date.month);
      });
    } catch (_) {}
  }

  void _handleFieldComplete(
    String value,
    TextEditingController current,
    FocusNode? nextFocus,
  ) {
    if (current == _dayController && value.length == 2) {
      nextFocus?.requestFocus();
    } else if (current == _monthController && value.length == 2) {
      nextFocus?.requestFocus();
    } else if (current == _yearController && value.length == 4) {
      nextFocus?.unfocus();
    }
    _updateSelectedDate();
  }

  TextEditingController? _prevControllerFor(TextEditingController current) {
    if (current == _monthController) return _dayController;
    if (current == _yearController) return _monthController;
    return null;
  }

  /// Primo backspace (1 -> 0): resti nel campo e entri in "attesa".
  /// Secondo backspace entro 1s (o long-press) su campo vuoto: vai al precedente.
  void _handleBackspace(
    TextEditingController current,
    FocusNode? previousFocus,
  ) {
    final lastLen = _lastLengths[current] ?? 0;
    final newLen = current.text.length;

    _lastLengths[current] = newLen;

    if (lastLen == 1 && newLen == 0) {
      // entra in attesa di secondo backspace
      _awaitingSecondBackspace[current] = true;
      _awaitingTimers[current]?.cancel();
      _awaitingTimers[current] = Timer(const Duration(seconds: 1), () {
        _awaitingSecondBackspace[current] = false;
      });
    }
  }

  /// Key handler per catturare il secondo backspace (es. tastiera hardware)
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

          // cancella ultimo char del precedente se presente
          final prevCtrl = _prevControllerFor(controller);
          if (prevCtrl != null && prevCtrl.text.isNotEmpty) {
            prevCtrl.text = prevCtrl.text.substring(
              0,
              prevCtrl.text.length - 1,
            );
            prevCtrl.selection = TextSelection.collapsed(
              offset: prevCtrl.text.length,
            );
            _lastLengths[prevCtrl] = prevCtrl.text.length;
          }
          return KeyEventResult.handled;
        }
        return KeyEventResult.ignored;
      },
      child: child,
    );
  }

  /// Long press (utile con soft keyboard che non propaga il secondo backspace)
  Widget _wrapWithLongPress({
    required Widget child,
    required TextEditingController controller,
    required FocusNode? previousFocus,
  }) {
    return GestureDetector(
      behavior: HitTestBehavior.translucent,
      onLongPress: () {
        if ((_awaitingSecondBackspace[controller] ?? false) &&
            controller.text.isEmpty) {
          previousFocus?.requestFocus();
          _awaitingSecondBackspace[controller] = false;
          _awaitingTimers[controller]?.cancel();

          final prevCtrl = _prevControllerFor(controller);
          if (prevCtrl != null && prevCtrl.text.isNotEmpty) {
            prevCtrl.text = prevCtrl.text.substring(
              0,
              prevCtrl.text.length - 1,
            );
            prevCtrl.selection = TextSelection.collapsed(
              offset: prevCtrl.text.length,
            );
            _lastLengths[prevCtrl] = prevCtrl.text.length;
          }
        }
      },
      child: child,
    );
  }

  void _toggleInputMode() {
    setState(() {
      if (_currentView == DatePickerView.manualInput) {
        if (_isManualInputValid) {
          try {
            final day = int.parse(_dayController.text);
            final month = int.parse(_monthController.text);
            final year = int.parse(_yearController.text);
            final newDate = DateTime(year, month, day);
            if (!(_futureOnly && _isBeforeToday(newDate))) {
              _selectedDate = newDate;
              _displayedMonth = DateTime(newDate.year, newDate.month);
            }
          } catch (_) {}
        }
        _currentView = DatePickerView.calendar;
      } else {
        _dayController.text = _selectedDate.day.toString().padLeft(2, '0');
        _monthController.text = _selectedDate.month.toString().padLeft(2, '0');
        _yearController.text = _selectedDate.year.toString();

        _lastLengths[_dayController] = _dayController.text.length;
        _lastLengths[_monthController] = _monthController.text.length;
        _lastLengths[_yearController] = _yearController.text.length;

        _isManualInputValid = true;
        _manualInputErrorMessage = null;
        _currentView = DatePickerView.manualInput;
      }
    });
  }

  void _showYearPicker() {
    setState(() {
      final idx = (_displayedMonth.year - _startYear).clamp(
        0,
        _endYear - _startYear,
      );
      _yearScrollController = ScrollController(initialScrollOffset: idx * 48.0);
      _currentView = DatePickerView.year;
    });
  }

  void _changeMonth(int delta) {
    setState(() {
      _displayedMonth = DateTime(
        _displayedMonth.year,
        _displayedMonth.month + delta,
      );
    });
  }

  bool get _canConfirm =>
      _currentView != DatePickerView.manualInput || _isManualInputValid;

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(24.0),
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
              child: _buildBody(),
            ),
            const SizedBox(height: 24),
            _buildActions(context),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;

    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          'Seleziona data',
          style: tt.titleLarge?.copyWith(
            fontWeight: FontWeight.bold,
            color: cs.onSurface,
          ),
        ),
        IconButton(
          onPressed: _toggleInputMode,
          icon: Icon(
            _currentView == DatePickerView.manualInput
                ? PhosphorIcons.calendarBlank(PhosphorIconsStyle.light)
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

  Widget _buildBody() {
    switch (_currentView) {
      case DatePickerView.manualInput:
        return _buildManualInputView();
      case DatePickerView.year:
        return _buildYearPickerView();
      case DatePickerView.calendar:
        return _buildCalendarView();
    }
  }

  Widget _buildCalendarView() {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;

    final daysInMonth = DateUtils.getDaysInMonth(
      _displayedMonth.year,
      _displayedMonth.month,
    );
    final first = DateTime(_displayedMonth.year, _displayedMonth.month, 1);
    final emptyDays = first.weekday - 1;

    return Column(
      key: const ValueKey('calendar-view'),
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            IconButton(
              onPressed: () => _changeMonth(-1),
              icon: const Icon(Icons.chevron_left),
            ),
            GestureDetector(
              onTap: _showYearPicker,
              child: Text(
                '${kMonthNames[_displayedMonth.month - 1]} ${_displayedMonth.year}',
                style: tt.titleMedium?.copyWith(fontWeight: FontWeight.w600),
              ),
            ),
            IconButton(
              onPressed: () => _changeMonth(1),
              icon: const Icon(Icons.chevron_right),
            ),
          ],
        ),
        const SizedBox(height: 16),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: const ['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom']
              .map(
                (d) => Text(
                  d,
                  style: tt.bodySmall?.copyWith(
                    fontWeight: FontWeight.bold,
                    color: cs.onSurfaceVariant,
                  ),
                ),
              )
              .toList(),
        ),
        const SizedBox(height: 8),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 7,
            mainAxisSpacing: 4,
            crossAxisSpacing: 4,
          ),
          itemCount: 42,
          itemBuilder: (_, i) {
            final dayNum = i - emptyDays + 1;
            if (i < emptyDays || dayNum > daysInMonth) return const SizedBox();

            final date = DateTime(
              _displayedMonth.year,
              _displayedMonth.month,
              dayNum,
            );
            final before = _futureOnly && _isBeforeToday(date);
            final isSel = DateUtils.isSameDay(date, _selectedDate);

            return GestureDetector(
              behavior: HitTestBehavior.opaque,
              onTap: before ? null : () => setState(() => _selectedDate = date),
              child: Container(
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: isSel ? cs.primary : cs.surfaceContainer,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  '$dayNum',
                  style: tt.bodyMedium?.copyWith(
                    color: isSel
                        ? cs.onPrimary
                        : (before
                            ? cs.onSurface.withValues(alpha: 0.4)
                            : cs.onSurface),
                    fontWeight: isSel ? FontWeight.bold : FontWeight.normal,
                  ),
                ),
              ),
            );
          },
        ),
      ],
    );
  }

  Widget _buildManualInputView() {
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

    InputDecoration buildDecoration(String label) {
      return InputDecoration(
        labelText: label,
        hintText: label == 'Anno' ? 'YYYY' : (label == 'Mese' ? 'MM' : 'GG'),
        filled: true,
        fillColor: cs.surface,
        contentPadding: const EdgeInsets.all(12),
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
      );
    }

    return Column(
      key: const ValueKey('manual-input'),
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            // Giorno
            Expanded(
              flex: 2,
              child: TextField(
                controller: _dayController,
                focusNode: _dayFocus,
                autofocus: true,
                textAlign: TextAlign.center,
                decoration: buildDecoration('Giorno'),
                keyboardType: TextInputType.number,
                inputFormatters: [
                  FilteringTextInputFormatter.digitsOnly,
                  LengthLimitingTextInputFormatter(2),
                  _DayInputFormatter(),
                ],
                onChanged: (value) {
                  _handleFieldComplete(value, _dayController, _monthFocus);
                },
              ),
            ),
            const SizedBox(width: 12),

            // Mese
            Expanded(
              flex: 2,
              child: _wrapWithKeyHandler(
                controller: _monthController,
                previousFocus: _dayFocus,
                child: _wrapWithLongPress(
                  controller: _monthController,
                  previousFocus: _dayFocus,
                  child: TextField(
                    controller: _monthController,
                    focusNode: _monthFocus,
                    textAlign: TextAlign.center,
                    decoration: buildDecoration('Mese'),
                    keyboardType: TextInputType.number,
                    inputFormatters: [
                      FilteringTextInputFormatter.digitsOnly,
                      LengthLimitingTextInputFormatter(2),
                      _MonthInputFormatter(),
                    ],
                    onChanged: (value) {
                      _handleFieldComplete(
                        value,
                        _monthController,
                        _yearFocus,
                      );
                      _handleBackspace(_monthController, _dayFocus);
                    },
                  ),
                ),
              ),
            ),
            const SizedBox(width: 12),

            // Anno
            Expanded(
              flex: 3,
              child: _wrapWithKeyHandler(
                controller: _yearController,
                previousFocus: _monthFocus,
                child: _wrapWithLongPress(
                  controller: _yearController,
                  previousFocus: _monthFocus,
                  child: TextField(
                    controller: _yearController,
                    focusNode: _yearFocus,
                    textAlign: TextAlign.center,
                    decoration: buildDecoration('Anno'),
                    keyboardType: TextInputType.number,
                    inputFormatters: [
                      FilteringTextInputFormatter.digitsOnly,
                      LengthLimitingTextInputFormatter(4),
                    ],
                    onChanged: (value) {
                      _handleFieldComplete(value, _yearController, null);
                      _handleBackspace(_yearController, _monthFocus);
                    },
                  ),
                ),
              ),
            ),
          ],
        ),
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

  Widget _buildYearPickerView() {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return SizedBox(
      key: const ValueKey('year-view'),
      height: 300,
      child: GridView.builder(
        controller: _yearScrollController,
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
          crossAxisCount: 3,
          childAspectRatio: 2.2,
          mainAxisSpacing: 8,
          crossAxisSpacing: 8,
        ),
        itemCount: _endYear - _startYear + 1,
        itemBuilder: (_, i) {
          final y = _startYear + i;
          final isSel = y == _displayedMonth.year;
          return TextButton(
            style: TextButton.styleFrom(
              backgroundColor:
                  isSel ? cs.primaryContainer : cs.surfaceContainer,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            onPressed: () {
              setState(() {
                _displayedMonth = DateTime(y, _displayedMonth.month);
                _currentView = DatePickerView.calendar;
              });
            },
            child: Text(
              '$y',
              style: tt.bodyLarge?.copyWith(
                color: isSel ? cs.onPrimaryContainer : cs.onSurface,
                fontWeight: isSel ? FontWeight.bold : FontWeight.normal,
              ),
            ),
          );
        },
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
                    final result = DateTime(
                      _selectedDate.year,
                      _selectedDate.month,
                      _selectedDate.day,
                    );
                    Navigator.of(context).pop(result);
                  }
                : null,
          ),
        ),
      ],
    );
  }
}

class _DayInputFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    if (newValue.text.isEmpty) return newValue;
    final value = int.tryParse(newValue.text);
    if (value == null) return oldValue;
    if (value > 31) return oldValue;
    return newValue;
  }
}

class _MonthInputFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    if (newValue.text.isEmpty) return newValue;
    final value = int.tryParse(newValue.text);
    if (value == null) return oldValue;
    if (value > 12) return oldValue;
    return newValue;
  }
}

