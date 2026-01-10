import 'package:flutter/material.dart';
import 'package:vaultflow_app/app/config/app_defaults.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

enum ButtonInteraction { slide, press }

/// Configurazione colori per lo StampButton.
class StampButtonColors {
  final Color primary;
  final Color error;
  final Color onPrimary;

  const StampButtonColors({
    required this.primary,
    required this.error,
    required this.onPrimary,
  });
}

/// Configurazione colori/icona per il JustifyButton.
class JustifyButtonConfig {
  final Color warningColor;
  final IconData icon;
  final Color onPrimary;

  const JustifyButtonConfig({
    required this.warningColor,
    required this.icon,
    required this.onPrimary,
  });
}

/// Notifier che gestisce lo stile e l'interazione (slide/press) dei pulsanti.
/// Lo stile dei colori è fisso.
class ButtonStyleNotifier extends ChangeNotifier {
  // Chiave per SharedPreferences (solo per l'interazione)
  static const _interactionPrefsKey = 'button_interaction_mode';

  // Stato interno
  ButtonInteraction _interaction = AppDefaults.timestampInteraction;
  bool _isLoading = true;

  // Getters pubblici
  ButtonInteraction get interaction => _interaction;
  bool get isLoading => _isLoading;

  ButtonStyleNotifier() {
    _loadSettings();
  }

  /// Carica l'impostazione di interazione da SharedPreferences.
  Future<void> _loadSettings() async {
    final prefs = await SharedPreferences.getInstance();

    // Carica il tipo di interazione
    final interactionName =
        prefs.getString(_interactionPrefsKey) ?? _interaction.name;
    _interaction = ButtonInteraction.values.firstWhere(
      (e) => e.name == interactionName,
      orElse: () => AppDefaults.timestampInteraction,
    );

    _isLoading = false;
    notifyListeners();
  }

  /// Imposta e salva il nuovo tipo di interazione.
  Future<void> setInteraction(ButtonInteraction newInteraction) async {
    if (_interaction == newInteraction) return;
    _interaction = newInteraction;
    notifyListeners();
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_interactionPrefsKey, newInteraction.name);
  }

  /// Restituisce i colori per lo StampButton (stile fisso Green/Red).
  StampButtonColors stampColors() {
    return const StampButtonColors(
      primary: Colors.green,
      error: Colors.red,
      onPrimary: Colors.white,
    );
  }

  /// Restituisce la configurazione per il JustifyButton (stile fisso Amber).
  JustifyButtonConfig justifyConfig() {
    return JustifyButtonConfig(
      warningColor: Colors.amber,
      icon: PhosphorIcons.clipboardText(PhosphorIconsStyle.light),
      onPrimary: Colors.black,
    );
  }
}

