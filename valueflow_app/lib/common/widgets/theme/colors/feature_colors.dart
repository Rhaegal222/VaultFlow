// lib/core/ui/style/colors/tile_colors.dart
import 'package:flutter/material.dart';

/// Palette generica per colorare tile con 80 colori organizzati in 16 "slice"
/// (gruppi cromatici), ciascuno composto da 5 tonalità in ordine crescente:
/// 200, 400, 600, 800, 1000 (1000 ≈ più scuro/saturo, derivato dai 900 Material).
///
/// Gruppi: red, pink, purple, deepPurple, indigo, blue, lightBlue, cyan,
/// teal, green, lightGreen, lime, yellow, amber, orange, deepOrange.
class FeatureColors {
  FeatureColors._();

  static const List<String> groupNames = <String>[
    'red',
    'pink',
    'purple',
    'deepPurple',
    'indigo',
    'blue',
    'lightBlue',
    'cyan',
    'teal',
    'green',
    'lightGreen',
    'lime',
    'yellow',
    'amber',
    'orange',
    'deepOrange',
  ];

  /// Mappa: nome gruppo → 5 tonalità (indice 0..4) = 200/400/600/800/1000
  static const Map<String, List<Color>> _palette = {
    'red': [
      Color(0xFFEF9A9A), // 200
      Color(0xFFEF5350), // 400
      Color(0xFFE53935), // 600
      Color(0xFFC62828), // 800
      Color(0xFFB71C1C), // 1000 (≈ 900)
    ],
    'pink': [
      Color(0xFFF48FB1), // 200
      Color(0xFFEC407A), // 400
      Color(0xFFD81B60), // 600
      Color(0xFFAD1457), // 800
      Color(0xFF880E4F), // 1000
    ],
    'purple': [
      Color(0xFFCE93D8), // 200
      Color(0xFFAB47BC), // 400
      Color(0xFF8E24AA), // 600
      Color(0xFF6A1B9A), // 800
      Color(0xFF4A148C), // 1000
    ],
    'deepPurple': [
      Color(0xFFB39DDB), // 200
      Color(0xFF7E57C2), // 400
      Color(0xFF5E35B1), // 600
      Color(0xFF4527A0), // 800
      Color(0xFF311B92), // 1000
    ],
    'indigo': [
      Color(0xFF9FA8DA), // 200
      Color(0xFF5C6BC0), // 400
      Color(0xFF3949AB), // 600
      Color(0xFF283593), // 800
      Color(0xFF1A237E), // 1000
    ],
    'blue': [
      Color(0xFF90CAF9), // 200
      Color(0xFF42A5F5), // 400
      Color(0xFF1E88E5), // 600
      Color(0xFF1565C0), // 800
      Color(0xFF0D47A1), // 1000
    ],
    'lightBlue': [
      Color(0xFF81D4FA), // 200
      Color(0xFF29B6F6), // 400
      Color(0xFF039BE5), // 600
      Color(0xFF0277BD), // 800
      Color(0xFF01579B), // 1000
    ],
    'cyan': [
      Color(0xFF80DEEA), // 200
      Color(0xFF26C6DA), // 400
      Color(0xFF00ACC1), // 600
      Color(0xFF00838F), // 800
      Color(0xFF006064), // 1000
    ],
    'teal': [
      Color(0xFF80CBC4), // 200
      Color(0xFF26A69A), // 400
      Color(0xFF00897B), // 600
      Color(0xFF00695C), // 800
      Color(0xFF004D40), // 1000
    ],
    'green': [
      Color(0xFFA5D6A7), // 200
      Color(0xFF66BB6A), // 400
      Color(0xFF43A047), // 600
      Color(0xFF2E7D32), // 800
      Color(0xFF1B5E20), // 1000
    ],
    'lightGreen': [
      Color(0xFFC5E1A5), // 200
      Color(0xFF9CCC65), // 400
      Color(0xFF7CB342), // 600
      Color(0xFF558B2F), // 800
      Color(0xFF33691E), // 1000
    ],
    'lime': [
      Color(0xFFE6EE9C), // 200
      Color(0xFFD4E157), // 400
      Color(0xFFC0CA33), // 600
      Color(0xFF9E9D24), // 800
      Color(0xFF827717), // 1000
    ],
    'yellow': [
      Color(0xFFFFE082), // 200
      Color(0xFFFFD54F), // 400
      Color(0xFFFFC107), // 600
      Color(0xFFFFA000), // 800
      Color(0xFFF57F17), // 1000
    ],
    'amber': [
      Color(0xFFFFECB3), // 200
      Color(0xFFFFCA28), // 400
      Color(0xFFFFB300), // 600
      Color(0xFFFF8F00), // 800
      Color(0xFFFF6F00), // 1000
    ],
    'orange': [
      Color(0xFFFFCC80), // 200
      Color(0xFFFFB74D), // 400
      Color(0xFFFB8C00), // 600
      Color(0xFFEF6C00), // 800
      Color(0xFFE65100), // 1000
    ],
    'deepOrange': [
      Color(0xFFFFAB91), // 200
      Color(0xFFFF7043), // 400
      Color(0xFFF4511E), // 600
      Color(0xFFD84315), // 800
      Color(0xFFBF360C), // 1000
    ],
  };

  // Cache chiave→colore per consistenza.
  static final Map<String, Color> _keyColorCache = <String, Color>{};
  static final Set<Color> _usedColors = <Color>{};

  static List<Color> _allColors() => [
        for (final g in groupNames) ..._palette[g]!,
      ];

  static List<Color> _allowedColors({String? group}) {
    if (group != null && _palette.containsKey(group)) {
      return List<Color>.unmodifiable(_palette[group]!);
    }
    return List<Color>.unmodifiable(_allColors());
  }

  static int _hash32(String s) {
    // FNV-1a 32-bit
    const int fnvPrime = 0x01000193;
    int hash = 0x811C9DC5;
    for (final int c in s.codeUnits) {
      hash ^= c & 0xFF;
      hash = (hash * fnvPrime) & 0xFFFFFFFF;
    }
    return hash & 0x7FFFFFFF;
  }

  static List<Color> getSlice(String group) {
    final key = groupNames.contains(group) ? group : null;
    if (key == null) return const <Color>[];
    return _palette[key]!;
  }

  /// tone: 0..4  (200/400/600/800/1000)
  static Color getColorFor(String group, int tone) {
    final colors = getSlice(group);
    if (colors.isEmpty || tone < 0 || tone > 4) return Colors.grey;
    return colors[tone];
  }

  static Color getBackgroundFor(
    String group,
    int tone, {
    double opacity = 0.10,
  }) {
    final base = getColorFor(group, tone);
    return base.withValues(alpha: opacity.clamp(0.0, 1.0));
  }

  /// Restituisce un colore deterministico per una chiave.
  /// Stessa chiave ⇒ stesso colore. Chiavi diverse ⇒ colori diversi finché
  /// ci sono colori liberi nello spazio consentito. Se [group] è passato,
  /// sceglie solo all'interno di quel gruppo cromatico.
  ///
  /// [excludedGroups]: Set di nomi di gruppi da escludere (default: {'yellow', 'lime', 'amber', 'red'})
  /// [excludedTones]: Set di indici di tonalità (0-4) da escludere (default: {0, 1} per 200 e 400)
  /// [minLuminance]: Soglia minima di luminanza (default: 0.0)
  /// [maxLuminance]: Soglia massima di luminanza (default: 0.65)
  static Color colorForKey(
    String key, {
    String? group,
    Set<String> excludedGroups = const {},
    Set<int> excludedTones = const {},
    double minLuminance = 0.0,
    double maxLuminance = 0.65,
  }) {
    if (key.isEmpty) return Colors.grey;

    final cached = _keyColorCache[key];
    if (cached != null) return cached;

    final space = _allowedColors(group: group);
    if (space.isEmpty) return Colors.grey;

    // Assicura che minLuminance <= maxLuminance
    final double minLum = minLuminance.clamp(0.0, 1.0);
    final double maxLum = maxLuminance.clamp(minLum, 1.0);

    // Filtra i colori in base a:
    // 1. Luminanza nel range [minLuminance, maxLuminance]
    // 2. Escludi gruppi specificati
    // 3. Escludi tonalità specifiche
    final suitableColors = space.where((color) {
      // Filtro luminanza nel range specificato
      final luminance = color.computeLuminance();
      if (luminance < minLum || luminance > maxLum) return false;

      // Se group è specificato esplicitamente, salta i filtri di gruppo
      if (group != null) return true;

      // Filtra per gruppo escluso
      for (final excludedGroup in excludedGroups) {
        final groupColors = _palette[excludedGroup];
        if (groupColors != null) {
          // Filtra per tonalità escluse all'interno del gruppo
          for (int toneIndex = 0; toneIndex < groupColors.length; toneIndex++) {
            if (excludedTones.contains(toneIndex) &&
                groupColors[toneIndex] == color) {
              return false;
            }
          }

          // Se il gruppo è completamente escluso (nessuna tonalità specifica)
          // e excludedTones è vuoto, escludi tutto il gruppo
          if (excludedTones.isEmpty && groupColors.contains(color)) {
            return false;
          }
        }
      }
      return true;
    }).toList();

    // Se tutti i colori sono filtrati, fallback ai colori originali
    if (suitableColors.isEmpty) {
      final start = _hash32(key) % space.length;
      Color candidate = space[start];

      if (_usedColors.contains(candidate)) {
        for (int i = 1; i < space.length; i++) {
          final next = space[(start + i) % space.length];
          if (!_usedColors.contains(next)) {
            candidate = next;
            break;
          }
        }
      }

      _keyColorCache[key] = candidate;
      _usedColors.add(candidate);
      return candidate;
    }

    final start = _hash32(key) % suitableColors.length;

    // Cerca il primo colore libero a partire da `start`.
    Color candidate = suitableColors[start];
    if (_usedColors.contains(candidate)) {
      for (int i = 1; i < suitableColors.length; i++) {
        final next = suitableColors[(start + i) % suitableColors.length];
        if (!_usedColors.contains(next)) {
          candidate = next;
          break;
        }
      }
    }

    _keyColorCache[key] = candidate;
    _usedColors.add(candidate);
    return candidate;
  }

  /// Variante di sfondo su base chiave.
  static Color backgroundForKey(
    String key, {
    String? group,
    double opacity = 0.10,
    Set<String> excludedGroups = const {'yellow', 'lime', 'amber', 'red'},
    Set<int> excludedTones = const {0, 1},
    double minLuminance = 0.0,
    double maxLuminance = 0.65,
  }) {
    final c = colorForKey(
      key,
      group: group,
      excludedGroups: excludedGroups,
      excludedTones: excludedTones,
      minLuminance: minLuminance,
      maxLuminance: maxLuminance,
    );
    return c.withValues(alpha: opacity.clamp(0.0, 1.0));
  }

  /// Restituisce un colore basato su un indice numerico, garantendo
  /// che indici adiacenti abbiano colori visivamente distanti (stride).
  static Color colorByIndex(int index) {
    if (index < 0) return Colors.grey;
    // Stride 7 (coprimo con 16) assicura un buon salto tra i gruppi.
    // 0->Red, 1->Cyan, 2->Orange, etc.
    final groupIndex = (index * 7) % groupNames.length;
    final groupName = groupNames[groupIndex];
    // Usa tonalità media (600 = index 2)
    return _palette[groupName]![2];
  }
}
