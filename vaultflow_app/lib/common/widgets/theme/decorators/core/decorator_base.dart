// core/decorator_base.dart
import 'package:flutter/material.dart';

/// Interfaccia base per tutte le configurazioni dei decoratori
abstract class DecoratorConfigBase {
  /// Tipo univoco del decoratore (usato per persistenza / lookup)
  String get type;

  /// Nome visualizzato nell'UI
  String get displayName;

  /// Descrizione del decoratore
  String get description;

  /// Icona rappresentativa (catalogo)
  IconData get icon;

  /// Colori per il gradient della card nel selettore
  List<Color> get gradientColors;

  // ---------------------------------------------------------------------------
  // 🔑 Proprietà “metrics” opzionali — se non valorizzate (null) useremo fallback
  // nel DecoratorMetrics.of(context) =>theme.colorScheme/valori di default
  // ---------------------------------------------------------------------------

  /// Raggio degli angoli applicato dal decoratore (se definito).
  double? get borderRadius => null;

  /// Colore del bordo “outline” standard (se definito).
  Color? get outlineColor => null;

  /// Colore di superficie di base applicato dal decoratore (se definito).
  Color? get surfaceColor => null;

  /// Larghezza del bordo outline (se definita).
  double? get outlineWidth => null;

  /// Padding esterno consigliato per contenuti decorati (se definito).
  EdgeInsets? get contentPadding => null;

  // ---------------------------------------------------------------------------

  /// Serializzazione JSON
  Map<String, dynamic> toJson();

  /// Validazione della configurazione
  bool validate();

  /// Applica l'effetto decorativo a un widget
  Widget applyTo(Widget child);

  /// Costruisce il pannello di controllo per questo decoratore
  Widget buildControlPanel(
    TextTheme tt,
    ColorScheme cs,
    Function(DecoratorConfigBase) onUpdate,
  );

  /// Factory per la deserializzazione JSON (implementata dalle sottoclassi)
  // static DecoratorConfigBase fromJson(Map<String, dynamic> json);
}

/// Interfaccia per le proprietà modificabili di un decoratore
abstract class DecoratorProperty<T> {
  String get name;
  String get displayName;
  T get value;
  T get defaultValue;
  T? get minValue;
  T? get maxValue;
  bool get treatAsInt;

  /// Aggiorna il valore nella configurazione
  DecoratorConfigBase updateValue(DecoratorConfigBase config, T newValue);

  /// Costruisce il controllo UI per questa proprietà
  Widget buildControl(TextTheme tt, ColorScheme cs, Function(T) onChanged);
}

/// Implementazione per proprietà di tipo double
class DoubleProperty extends DecoratorProperty<double> {
  @override
  final String name;
  @override
  final String displayName;
  @override
  final double value;
  @override
  final double defaultValue;
  @override
  final double? minValue;
  @override
  final double? maxValue;
  @override
  final bool treatAsInt;
  final Function(DecoratorConfigBase, double) updater;

  DoubleProperty({
    required this.name,
    required this.displayName,
    required this.value,
    required this.defaultValue,
    required this.updater,
    this.minValue,
    this.maxValue,
    this.treatAsInt = false,
  });

  @override
  DecoratorConfigBase updateValue(DecoratorConfigBase config, double newValue) {
    return updater(config, newValue);
  }

  @override
  Widget buildControl(
      TextTheme tt, ColorScheme cs, Function(double) onChanged) {
    final divisions = treatAsInt && minValue != null && maxValue != null
        ? (maxValue! - minValue!).round()
        : 20;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          '$displayName: ${treatAsInt ? value.round().toString() : value.toStringAsFixed(2)}',
          style: tt.bodyMedium,
        ),
        Slider(
          value: value.clamp(minValue ?? 0.0, maxValue ?? 1.0),
          min: minValue ?? 0.0,
          max: maxValue ?? 1.0,
          divisions: divisions > 0 ? divisions : null,
          onChanged: onChanged,
          activeColor: cs.primary,
          inactiveColor: cs.surfaceContainerHighest,
        ),
        const SizedBox(height: 8),
      ],
    );
  }
}

/// Implementazione per proprietà di tipo bool
class BoolProperty extends DecoratorProperty<bool> {
  @override
  final String name;
  @override
  final String displayName;
  @override
  final bool value;
  @override
  final bool defaultValue;
  @override
  bool? get minValue => null;
  @override
  bool? get maxValue => null;
  @override
  bool get treatAsInt => false;
  final Function(DecoratorConfigBase, bool) updater;

  BoolProperty({
    required this.name,
    required this.displayName,
    required this.value,
    required this.defaultValue,
    required this.updater,
  });

  @override
  DecoratorConfigBase updateValue(DecoratorConfigBase config, bool newValue) {
    return updater(config, newValue);
  }

  @override
  Widget buildControl(TextTheme tt, ColorScheme cs, Function(bool) onChanged) {
    return SwitchListTile(
      title: Text(displayName, style: tt.bodyMedium),
      value: value,
      onChanged: onChanged,
      dense: true,
      contentPadding: EdgeInsets.zero,
      activeThumbColor: cs.primary,
    );
  }
}

/// Implementazione per proprietà di tipo Color
class ColorProperty extends DecoratorProperty<Color?> {
  @override
  final String name;
  @override
  final String displayName;
  @override
  final Color? value;
  @override
  final Color? defaultValue;
  @override
  Color? get minValue => null;
  @override
  Color? get maxValue => null;
  @override
  bool get treatAsInt => false;
  final Function(DecoratorConfigBase, Color?) updater;

  ColorProperty({
    required this.name,
    required this.displayName,
    required this.value,
    required this.defaultValue,
    required this.updater,
  });

  @override
  DecoratorConfigBase updateValue(DecoratorConfigBase config, Color? newValue) {
    return updater(config, newValue);
  }

  @override
  Widget buildControl(
      TextTheme tt, ColorScheme cs, Function(Color?) onChanged) {
    return ListTile(
      title: Text(displayName, style: tt.bodyMedium),
      trailing: Container(
        width: 40,
        height: 40,
        decoration: BoxDecoration(
          color: value ?? Colors.transparent,
          border: Border.all(color: cs.outline),
          borderRadius: BorderRadius.circular(8),
        ),
      ),
      onTap: () {},
      contentPadding: EdgeInsets.zero,
    );
  }
}
