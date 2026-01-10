// ================================================================
// FILE: lib/core/ui/controls/layout/control_calendar.dart
// ================================================================

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

/// Enum per le modalità di visualizzazione del calendario
enum CalendarViewMode {
  /// Vista mensile: griglia con tutti i giorni del mese
  month,

  /// Vista settimanale: lista dettagliata dei giorni della settimana
  week,

  /// Vista lista: lista verticale di giorni con contenuti
  list,
}

/// Enum per il tipo di selezione
enum CalendarSelectionMode {
  /// Nessuna selezione (solo visualizzazione)
  none,

  /// Selezione singola data
  single,

  /// Selezione intervallo di date
  range,

  /// Selezione multipla di date
  multiple,
}

/// Modello per un elemento mostrato in una data del calendario
@immutable
class CalendarItem {
  /// Identificativo univoco dell'elemento
  final String id;

  /// Data associata all'elemento
  final DateTime date;

  /// Colore distintivo dell'elemento
  final Color color;

  /// Badge o indicatore (opzionale)
  final Widget? badge;

  /// Dati custom associati all'elemento
  final Map<String, dynamic>? data;

  const CalendarItem({
    required this.id,
    required this.date,
    required this.color,
    this.badge,
    this.data,
  });

  /// Verifica se l'elemento appartiene a una specifica data
  bool isOnDate(DateTime checkDate) {
    return date.year == checkDate.year &&
        date.month == checkDate.month &&
        date.day == checkDate.day;
  }
}

/// Builder per il contenuto di un giorno del calendario
typedef CalendarDayBuilder = Widget Function(
  TextTheme tt,
  ColorScheme cs,
  DateTime date,
  List<CalendarItem> items,
  bool isSelected,
);

/// Callback quando viene selezionata una data
typedef CalendarDateCallback = void Function(DateTime date);

/// Callback quando vengono selezionate più date
typedef CalendarDatesCallback = void Function(List<DateTime> dates);

/// Callback quando viene selezionato un intervallo
typedef CalendarRangeCallback = void Function(DateTime start, DateTime end);

/// Controllo calendario generico e riutilizzabile
class CalendarControl extends UiControl {
  /// Elementi da visualizzare nel calendario
  final List<CalendarItem> items;

  /// Modalità di visualizzazione corrente
  final CalendarViewMode viewMode;

  /// Modalità di selezione
  final CalendarSelectionMode selectionMode;

  /// Data iniziale da visualizzare
  final DateTime? initialDate;

  /// Data o date selezionate
  final DateTime? selectedDate;
  final List<DateTime>? selectedDates;
  final DateTime? rangeStart;
  final DateTime? rangeEnd;

  /// Callbacks
  final CalendarDateCallback? onDateSelected;
  final CalendarDatesCallback? onDatesSelected;
  final CalendarRangeCallback? onRangeSelected;
  final Function(CalendarItem)? onItemTap;

  /// Builder custom per il contenuto del giorno
  final CalendarDayBuilder? dayBuilder;

  /// Builder custom per l'header del calendario
  final Widget Function(BuildContext context, DateTime currentDate)?
      headerBuilder;

  /// Mostra i controlli di navigazione (prev/next/today)
  final bool showNavigationControls;

  /// Mostra il selettore di vista
  final bool showViewSelector;

  /// Permette di cambiare modalità di vista
  final ValueChanged<CalendarViewMode>? onViewModeChanged;

  /// Colore accent per elementi selezionati e controlli
  final Color? accentColor;

  /// Nascondi giorni fuori dal mese corrente (vista month)
  final bool hideOutOfMonthDays;

  /// Primo giorno della settimana (1 = Lunedì, 7 = Domenica)
  final int firstDayOfWeek;

  /// Locale per la formattazione delle date
  final String locale;

  /// Mostra indicatori degli item sotto ogni giorno
  final bool showItemIndicators;

  /// Numero massimo di indicatori da mostrare per giorno
  final int maxIndicatorsPerDay;

  const CalendarControl({
    super.key,
    super.label,
    this.items = const [],
    this.viewMode = CalendarViewMode.month,
    this.selectionMode = CalendarSelectionMode.none,
    this.initialDate,
    this.selectedDate,
    this.selectedDates,
    this.rangeStart,
    this.rangeEnd,
    this.onDateSelected,
    this.onDatesSelected,
    this.onRangeSelected,
    this.onItemTap,
    this.dayBuilder,
    this.headerBuilder,
    this.showNavigationControls = true,
    this.showViewSelector = false,
    this.onViewModeChanged,
    this.accentColor,
    this.hideOutOfMonthDays = false,
    this.firstDayOfWeek = 1, // Lunedì
    this.locale = 'it_IT',
    this.showItemIndicators = true,
    this.maxIndicatorsPerDay = 3,
    super.isEnabled = true,
    super.wrapWithDecorator = false,
  });

  @override
  Widget buildCore(BuildContext context) {
    return _CalendarControlState(
      control: this,
    );
  }
}

/// State interno del CalendarControl
class _CalendarControlState extends StatefulWidget {
  final CalendarControl control;

  const _CalendarControlState({required this.control});

  @override
  State<_CalendarControlState> createState() => _CalendarControlStateImpl();
}

class _CalendarControlStateImpl extends State<_CalendarControlState> {
  late DateTime _currentDate;
  late CalendarViewMode _currentViewMode;

  CalendarControl get control => widget.control;

  @override
  void initState() {
    super.initState();
    _currentDate = control.initialDate ?? DateTime.now();
    _currentViewMode = control.viewMode;
  }

  @override
  void didUpdateWidget(_CalendarControlState oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.control.viewMode != control.viewMode) {
      _currentViewMode = control.viewMode;
    }
  }

  // ========================================================================
  // Navigation Methods
  // ========================================================================

  void _previousPeriod() {
    setState(() {
      if (_currentViewMode == CalendarViewMode.month) {
        _currentDate = DateTime(_currentDate.year, _currentDate.month - 1);
      } else if (_currentViewMode == CalendarViewMode.week) {
        _currentDate = _currentDate.subtract(const Duration(days: 7));
      } else {
        _currentDate = _currentDate.subtract(const Duration(days: 1));
      }
    });
  }

  void _nextPeriod() {
    setState(() {
      if (_currentViewMode == CalendarViewMode.month) {
        _currentDate = DateTime(_currentDate.year, _currentDate.month + 1);
      } else if (_currentViewMode == CalendarViewMode.week) {
        _currentDate = _currentDate.add(const Duration(days: 7));
      } else {
        _currentDate = _currentDate.add(const Duration(days: 1));
      }
    });
  }

  void _goToToday() {
    setState(() => _currentDate = DateTime.now());
  }

  void _changeViewMode(CalendarViewMode mode) {
    setState(() => _currentViewMode = mode);
    control.onViewModeChanged?.call(mode);
  }

  // ========================================================================
  // Data Methods
  // ========================================================================

  DateTime _startOfWeek(DateTime date) {
    return date
        .subtract(Duration(days: (date.weekday - control.firstDayOfWeek) % 7));
  }

  List<CalendarItem> _getItemsForDate(DateTime date) {
    return control.items.where((item) => item.isOnDate(date)).toList();
  }

  bool _isToday(DateTime date) {
    final now = DateTime.now();
    return _isSameDay(date, now);
  }

  bool _isSameDay(DateTime a, DateTime b) {
    return a.year == b.year && a.month == b.month && a.day == b.day;
  }

  bool _isSelected(DateTime date) {
    if (control.selectedDate != null) {
      return _isSameDay(date, control.selectedDate!);
    }

    if (control.selectedDates != null) {
      return control.selectedDates!.any((d) => _isSameDay(d, date));
    }

    if (control.rangeStart != null && control.rangeEnd != null) {
      return date
              .isAfter(control.rangeStart!.subtract(const Duration(days: 1))) &&
          date.isBefore(control.rangeEnd!.add(const Duration(days: 1)));
    }

    return false;
  }

  void _handleDateTap(DateTime date) {
    if (!control.isEnabled) return;

    switch (control.selectionMode) {
      case CalendarSelectionMode.none:
        break;
      case CalendarSelectionMode.single:
        control.onDateSelected?.call(date);
        break;
      case CalendarSelectionMode.multiple:
        // Gestione selezione multipla
        break;
      case CalendarSelectionMode.range:
        // Gestione selezione range
        break;
    }
  }

  String _getPeriodTitle() {
    switch (_currentViewMode) {
      case CalendarViewMode.month:
        return DateFormat('MMMM yyyy', control.locale).format(_currentDate);
      case CalendarViewMode.week:
        final start = _startOfWeek(_currentDate);
        final end = start.add(const Duration(days: 6));
        return '${DateFormat('d MMM', control.locale).format(start)} - ${DateFormat('d MMM yyyy', control.locale).format(end)}';
      case CalendarViewMode.list:
        return DateFormat('EEEE d MMMM yyyy', control.locale)
            .format(_currentDate);
    }
  }

  // ========================================================================
  // Build Methods
  // ========================================================================

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final accentColor = control.accentColor ?? cs.primary;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: [
        // Label (se presente)
        if (control.label != null) ...[
          Padding(
            padding: const EdgeInsets.only(bottom: LayoutConstants.spacing8),
            child: Text(
              control.label!,
              style: tt.titleMedium?.copyWith(
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],

        // Header con controlli di navigazione
        if (control.showNavigationControls) _buildHeader(tt, cs, accentColor),

        const SizedBox(height: LayoutConstants.spacing16),

        // Contenuto calendario in base alla vista
        if (_currentViewMode == CalendarViewMode.month)
          _buildMonthView(tt, cs, accentColor)
        else if (_currentViewMode == CalendarViewMode.week)
          _buildWeekView(tt, cs, accentColor)
        else
          _buildListView(tt, cs, accentColor),
      ],
    );
  }

  Widget _buildHeader(TextTheme tt, ColorScheme cs, Color accentColor) {
    if (control.headerBuilder != null) {
      return control.headerBuilder!(context, _currentDate);
    }

    return Container(
      padding: const EdgeInsets.all(LayoutConstants.spacing12),
      decoration: BoxDecoration(
        color: cs.surfaceContainerLow,
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
        ),
      ),
      child: Row(
        children: [
          // Pulsante periodo precedente
          IconButton(
            icon: Icon(PhosphorIcons.arrowLeft(PhosphorIconsStyle.light)),
            onPressed: control.isEnabled ? _previousPeriod : null,
            iconSize: 20,
            tooltip: 'Precedente',
          ),

          // Titolo periodo
          Expanded(
            child: Text(
              _getPeriodTitle(),
              textAlign: TextAlign.center,
              style: tt.titleMedium?.copyWith(
                fontWeight: FontWeight.w700,
              ),
            ),
          ),

          // Pulsante periodo successivo
          IconButton(
            icon: Icon(PhosphorIcons.arrowRight(PhosphorIconsStyle.light)),
            onPressed: control.isEnabled ? _nextPeriod : null,
            iconSize: 20,
            tooltip: 'Successivo',
          ),

          const SizedBox(width: 8),

          // Pulsante oggi
          TextButton.icon(
            onPressed: control.isEnabled ? _goToToday : null,
            icon: Icon(PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                size: 16),
            label: const Text('Oggi'),
            style: TextButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            ),
          ),

          // Selettore vista (se abilitato)
          if (control.showViewSelector) ...[
            const SizedBox(width: 8),
            _buildViewSelector(tt, cs, accentColor),
          ],
        ],
      ),
    );
  }

  Widget _buildViewSelector(TextTheme tt, ColorScheme cs, Color accentColor) {
    return Container(
      decoration: BoxDecoration(
        color: cs.surface,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: cs.outlineVariant),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          _buildViewButton(
              CalendarViewMode.month,
              'Mese',
              PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
              accentColor,
              tt,
              cs),
          _buildViewButton(
              CalendarViewMode.week,
              'Settimana',
              PhosphorIcons.calendar(PhosphorIconsStyle.light),
              accentColor,
              tt,
              cs),
          _buildViewButton(
              CalendarViewMode.list,
              'Lista',
              PhosphorIcons.list(PhosphorIconsStyle.light),
              accentColor,
              tt,
              cs),
        ],
      ),
    );
  }

  Widget _buildViewButton(
    CalendarViewMode mode,
    String tooltip,
    IconData icon,
    Color accentColor,
    TextTheme tt,
    ColorScheme cs,
  ) {
    final isSelected = _currentViewMode == mode;

    return Tooltip(
      message: tooltip,
      child: InkWell(
        onTap: control.isEnabled ? () => _changeViewMode(mode) : null,
        borderRadius: BorderRadius.circular(6),
        child: Container(
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            color: isSelected
                ? accentColor.withValues(alpha: 0.1)
                : Colors.transparent,
            borderRadius: BorderRadius.circular(6),
          ),
          child: Icon(
            icon,
            size: 18,
            color: isSelected ? accentColor : cs.onSurfaceVariant,
          ),
        ),
      ),
    );
  }

  // ========================================================================
  // Vista Mensile
  // ========================================================================

  Widget _buildMonthView(TextTheme tt, ColorScheme cs, Color accentColor) {
    final daysInMonth =
        DateUtils.getDaysInMonth(_currentDate.year, _currentDate.month);
    final firstDayOfMonth = DateTime(_currentDate.year, _currentDate.month, 1);
    final startingWeekday =
        (firstDayOfMonth.weekday - control.firstDayOfWeek) % 7;

    // Calcola il numero totale di celle da mostrare
    final totalCells = ((daysInMonth + startingWeekday) / 7).ceil() * 7;

    return Container(
      decoration: BoxDecoration(
        color: cs.surface,
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
        ),
      ),
      child: Column(
        children: [
          // Header giorni settimana
          _buildWeekdayHeader(tt, cs),
          const Divider(height: 1),

          // Griglia giorni
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 7,
              childAspectRatio: 1.0,
            ),
            itemCount: totalCells,
            itemBuilder: (context, index) {
              final dayOffset = index - startingWeekday;

              if (dayOffset < 0 || dayOffset >= daysInMonth) {
                // Giorni fuori dal mese corrente
                if (control.hideOutOfMonthDays) {
                  return const SizedBox();
                }

                // Mostra giorni del mese precedente/successivo
                final date = dayOffset < 0
                    ? DateTime(
                        _currentDate.year, _currentDate.month, dayOffset + 1)
                    : DateTime(_currentDate.year, _currentDate.month + 1,
                        dayOffset - daysInMonth + 1);

                return _buildMonthDayCell(
                  tt,
                  cs,
                  accentColor,
                  date,
                  [],
                  isOutOfMonth: true,
                );
              }

              final date = DateTime(
                  _currentDate.year, _currentDate.month, dayOffset + 1);
              final items = _getItemsForDate(date);

              return _buildMonthDayCell(tt, cs, accentColor, date, items);
            },
          ),
        ],
      ),
    );
  }

  Widget _buildWeekdayHeader(TextTheme tt, ColorScheme cs) {
    final weekdays = <String>[];
    final baseDate =
        DateTime(2024, 1, control.firstDayOfWeek); // Lunedì 1 gennaio 2024

    for (int i = 0; i < 7; i++) {
      final date = baseDate.add(Duration(days: i));
      weekdays.add(DateFormat('EEE', control.locale).format(date));
    }

    return Container(
      padding: const EdgeInsets.symmetric(vertical: 8),
      color: cs.surfaceContainerLow,
      child: Row(
        children: weekdays.map((day) {
          return Expanded(
            child: Text(
              day,
              textAlign: TextAlign.center,
              style: tt.labelSmall?.copyWith(
                fontWeight: FontWeight.w600,
                color: cs.onSurfaceVariant,
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildMonthDayCell(
    TextTheme tt,
    ColorScheme cs,
    Color accentColor,
    DateTime date,
    List<CalendarItem> items, {
    bool isOutOfMonth = false,
  }) {
    final isToday = _isToday(date);
    final isSelected = _isSelected(date);
    final hasItems = items.isNotEmpty;

    // Usa il dayBuilder custom se fornito
    if (control.dayBuilder != null && !isOutOfMonth) {
      return InkWell(
        onTap: control.isEnabled ? () => _handleDateTap(date) : null,
        child: control.dayBuilder!(tt, cs, date, items, isSelected),
      );
    }

    // Builder di default
    return InkWell(
      onTap: control.isEnabled && !isOutOfMonth
          ? () => _handleDateTap(date)
          : null,
      child: Container(
        margin: const EdgeInsets.all(2),
        decoration: BoxDecoration(
          color: isSelected
              ? accentColor.withValues(alpha: 0.15)
              : (isToday ? accentColor.withValues(alpha: 0.05) : null),
          borderRadius: BorderRadius.circular(8),
          border: isToday
              ? Border.all(color: accentColor, width: 2)
              : (isSelected
                  ? Border.all(color: accentColor, width: 1.5)
                  : null),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            // Numero giorno
            Text(
              '${date.day}',
              style: tt.bodyMedium?.copyWith(
                fontWeight:
                    isToday || isSelected ? FontWeight.w700 : FontWeight.w500,
                color: isOutOfMonth
                    ? cs.onSurface.withValues(alpha: 0.3)
                    : (isToday || isSelected ? accentColor : cs.onSurface),
              ),
            ),

            // Indicatori items
            if (control.showItemIndicators && hasItems && !isOutOfMonth) ...[
              const SizedBox(height: 4),
              Wrap(
                spacing: 2,
                runSpacing: 2,
                alignment: WrapAlignment.center,
                children: items.take(control.maxIndicatorsPerDay).map((item) {
                  return Container(
                    width: 6,
                    height: 6,
                    decoration: BoxDecoration(
                      color: item.color,
                      shape: BoxShape.circle,
                    ),
                  );
                }).toList(),
              ),
              if (items.length > control.maxIndicatorsPerDay)
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: Text(
                    '+${items.length - control.maxIndicatorsPerDay}',
                    style: tt.labelSmall?.copyWith(
                      fontSize: 8,
                      color: cs.onSurfaceVariant,
                    ),
                  ),
                ),
            ],
          ],
        ),
      ),
    );
  }

  // ========================================================================
  // Vista Settimanale
  // ========================================================================

  Widget _buildWeekView(TextTheme tt, ColorScheme cs, Color accentColor) {
    final startOfWeek = _startOfWeek(_currentDate);

    return ListView.separated(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: 7,
      separatorBuilder: (_, __) => const SizedBox(height: 8),
      itemBuilder: (context, index) {
        final date = startOfWeek.add(Duration(days: index));
        final items = _getItemsForDate(date);

        return _buildWeekDaySection(tt, cs, accentColor, date, items);
      },
    );
  }

  Widget _buildWeekDaySection(
    TextTheme tt,
    ColorScheme cs,
    Color accentColor,
    DateTime date,
    List<CalendarItem> items,
  ) {
    final isToday = _isToday(date);
    final isSelected = _isSelected(date);

    return Container(
      decoration: BoxDecoration(
        color: cs.surface,
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: Border.all(
          color: isToday || isSelected
              ? accentColor.withValues(alpha: 0.5)
              : cs.outlineVariant.withValues(alpha: 0.3),
          width: isToday || isSelected ? 2 : 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header giorno
          InkWell(
            onTap: control.isEnabled ? () => _handleDateTap(date) : null,
            borderRadius: const BorderRadius.only(
              topLeft: Radius.circular(LayoutConstants.radius16 - 1),
              topRight: Radius.circular(LayoutConstants.radius16 - 1),
            ),
            child: Container(
              padding: const EdgeInsets.all(LayoutConstants.spacing12),
              decoration: BoxDecoration(
                color: isToday || isSelected
                    ? accentColor.withValues(alpha: 0.1)
                    : cs.surfaceContainerLow,
                borderRadius: const BorderRadius.only(
                  topLeft: Radius.circular(LayoutConstants.radius16 - 1),
                  topRight: Radius.circular(LayoutConstants.radius16 - 1),
                ),
              ),
              child: Row(
                children: [
                  Text(
                    DateFormat('EEEE d MMMM', control.locale).format(date),
                    style: tt.titleSmall?.copyWith(
                      fontWeight: FontWeight.w700,
                      color: isToday || isSelected ? accentColor : cs.onSurface,
                    ),
                  ),
                  const Spacer(),
                  if (items.isNotEmpty)
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 8, vertical: 4),
                      decoration: BoxDecoration(
                        color: accentColor.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Text(
                        '${items.length}',
                        style: tt.labelSmall?.copyWith(
                          color: accentColor,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),

          // Contenuto items del giorno
          if (items.isEmpty)
            Padding(
              padding: const EdgeInsets.all(LayoutConstants.spacing16),
              child: Center(
                child: Text(
                  'Nessun elemento',
                  style: tt.bodySmall?.copyWith(
                    color: cs.onSurfaceVariant,
                    fontStyle: FontStyle.italic,
                  ),
                ),
              ),
            )
          else if (control.dayBuilder != null)
            Padding(
              padding: const EdgeInsets.all(LayoutConstants.spacing8),
              child: control.dayBuilder!(tt, cs, date, items, isSelected),
            )
          else
            _buildDefaultItemsList(tt, cs, items),
        ],
      ),
    );
  }

  // ========================================================================
  // Vista Lista
  // ========================================================================

  Widget _buildListView(TextTheme tt, ColorScheme cs, Color accentColor) {
    final date = _currentDate;
    final items = _getItemsForDate(date);
    final isToday = _isToday(date);
    final isSelected = _isSelected(date);

    return Container(
      decoration: BoxDecoration(
        color: cs.surface,
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: Border.all(
          color: isToday || isSelected
              ? accentColor.withValues(alpha: 0.5)
              : cs.outlineVariant.withValues(alpha: 0.3),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header data
          Container(
            padding: const EdgeInsets.all(LayoutConstants.spacing16),
            decoration: BoxDecoration(
              color: isToday || isSelected
                  ? accentColor.withValues(alpha: 0.1)
                  : cs.surfaceContainerLow,
              borderRadius: const BorderRadius.only(
                topLeft: Radius.circular(LayoutConstants.radius16 - 1),
                topRight: Radius.circular(LayoutConstants.radius16 - 1),
              ),
            ),
            child: Row(
              children: [
                Text(
                  DateFormat('EEEE d MMMM yyyy', control.locale).format(date),
                  style: tt.titleMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                    color: isToday || isSelected ? accentColor : cs.onSurface,
                  ),
                ),
                const Spacer(),
                if (items.isNotEmpty)
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: accentColor.withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      '${items.length} elementi',
                      style: tt.labelSmall?.copyWith(
                        color: accentColor,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
              ],
            ),
          ),

          // Contenuto
          if (items.isEmpty)
            Padding(
              padding: const EdgeInsets.all(LayoutConstants.spacing24),
              child: Center(
                child: Column(
                  children: [
                    Icon(
                      PhosphorIcons.fileX(PhosphorIconsStyle.light),
                      size: 48,
                      color: cs.onSurfaceVariant.withValues(alpha: 0.5),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'Nessun elemento per questa data',
                      style: tt.bodyMedium?.copyWith(
                        color: cs.onSurfaceVariant,
                        fontStyle: FontStyle.italic,
                      ),
                    ),
                  ],
                ),
              ),
            )
          else if (control.dayBuilder != null)
            Padding(
              padding: const EdgeInsets.all(LayoutConstants.spacing12),
              child: control.dayBuilder!(tt, cs, date, items, isSelected),
            )
          else
            _buildDefaultItemsList(tt, cs, items),
        ],
      ),
    );
  }

  // ========================================================================
  // Helper Widget
  // ========================================================================

  Widget _buildDefaultItemsList(
    TextTheme tt,
    ColorScheme cs,
    List<CalendarItem> items,
  ) {
    return Padding(
      padding: const EdgeInsets.all(LayoutConstants.spacing8),
      child: Column(
        children: items.map((item) {
          return Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: InkWell(
              onTap: control.onItemTap != null
                  ? () => control.onItemTap!(item)
                  : null,
              borderRadius: BorderRadius.circular(8),
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: cs.surfaceContainerLow,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(
                    color: item.color.withValues(alpha: 0.3),
                  ),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 4,
                      height: 40,
                      decoration: BoxDecoration(
                        color: item.color,
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            item.id,
                            style: tt.bodyMedium?.copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          if (item.data != null) ...[
                            const SizedBox(height: 4),
                            Text(
                              item.data.toString(),
                              style: tt.bodySmall?.copyWith(
                                color: cs.onSurfaceVariant,
                              ),
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ],
                        ],
                      ),
                    ),
                    if (item.badge != null) item.badge!,
                  ],
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }
}

