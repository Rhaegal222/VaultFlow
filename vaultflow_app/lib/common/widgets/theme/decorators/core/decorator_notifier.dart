// lib/core/ui/style/decorators/core/decorator_notifier.dart
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

import 'package:shared_preferences/shared_preferences.dart';
import 'decorator_base.dart';
import 'decorator_registry.dart';
import 'generated_registry.dart';

class DecoratorNotifier extends ChangeNotifier {
  static const _storageKey = 'decorator_config_v2';
  static const _source = 'DecoratorNotifier';

  final DecoratorRegistry _registry = DecoratorRegistry();
  final LogMessageUseCase _logger;

  DecoratorConfigBase? _current;
  DecoratorConfigBase? get current => _current;
  String? get currentType => _current?.type;

  // Costruttore "light": non fa lavoro pesante
  DecoratorNotifier({LogMessageUseCase? logger})
      : _logger = logger ?? GetIt.I<LogMessageUseCase>() {
    // 1) Registra TUTTI (clay first)
    registerAllDecorators();

    // 2) Carica config salvata o imposta default
    _load(); // tua funzione esistente
  }

  /// Call this once after creation (es. `..initialize()` nel Provider)
  Future<void> initialize() async {
    await _initializeRegistry(); // 1) registra TUTTI i decoratori
    await _ensureDefaultPresent(); // 2) aspetta che 'clay' sia registrato
    await _load(); // 3) carica/persistenza
  }

  Future<void> _initializeRegistry() async {
    try {
      // Sincrono: registra tutti i decoratori (clay per primo)
      registerAllDecorators();

      // Sanity check: verifica che il default esista
      if (_registry.getByType(DecoratorRegistry.kDefaultDecoratorType) ==
          null) {
        _logger.warning(
          "Default '${DecoratorRegistry.kDefaultDecoratorType}' non presente nel registry. [$_source]",
          error: _source,
        );
      }
    } catch (e) {
      _logger.error('Errore inizializzazione registry [$_source] ❌', error: e);
    }
  }

  /// Con codegen sincrono non serve attendere: facciamo solo un check.
  Future<void> _ensureDefaultPresent() async {
    final hasDefault =
        _registry.getByType(DecoratorRegistry.kDefaultDecoratorType) != null;

    if (!hasDefault) {
      // Fallback informativo: c'è almeno un decoratore registrato?
      final any = _registry.availableDecorators;
      if (any.isEmpty) {
        _logger.warning(
          'Registry vuoto: nessun decoratore disponibile. [$_source]',
          error: _source,
        );
      } else {
        _logger.warning(
          "Default mancante: userò '${any.first.type}' come fallback quando necessario. [$_source]",
          error: _source,
        );
      }
    }
  }

  /// Lista di tutti i decoratori disponibili
  List<DecoratorConfigBase> get availableDecorators =>
      _registry.availableDecorators;

  /// Lista dei tipi disponibili
  List<String> get availableTypes => _registry.availableTypes;

  /// Imposta il decoratore per tipo
  Future<void> setType(String type) async {
    final newConfig = _registry.getByType(type);

    if (newConfig != null && newConfig.type != _current?.type) {
      _current = newConfig;
      notifyListeners();
      await _save();
    }
  }

  /// Aggiorna la configurazione corrente
  Future<void> updateConfig(DecoratorConfigBase config) async {
    if (!config.validate()) {
      _logger.error(
        'Configurazione decoratore non valida: ${config.type} [$_source]',
        error: _source,
      );
      return;
    }

    if (_current?.type == config.type) {
      _current = config;
      notifyListeners();
      await _save();
    }
  }

  /// Imposta il decoratore di default (clay) se disponibile
  Future<void> setDefault() async {
    final def = _registry.defaultDecorator;
    if (def == null) {
      _logger.warning(
        'Impossibile impostare il default: nessun decoratore registrato [$_source]',
        error: _source,
      );
      return;
    }
    _current = def;
    notifyListeners();
    await _save();
  }

  /// "Rimuovere" l’attivo → torna al default
  Future<void> setNone() => setDefault();

  /// Forza una ricarica del registry (utile durante sviluppo)
  void refreshRegistry() {
    _registry.refresh();
    notifyListeners();
  }

  Future<void> _load() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final jsonStr = prefs.getString(_storageKey);

      if (jsonStr != null) {
        final json = jsonDecode(jsonStr) as Map<String, dynamic>;
        final restoredConfig = _registry.fromJson(json);

        if (restoredConfig != null && restoredConfig.validate()) {
          _current = restoredConfig;
          notifyListeners();
          return;
        }
      }

      // Nessuna config valida salvata → fallback al default (clay)
      final def = _registry.defaultDecorator;
      if (def != null) {
        _current = def;
        notifyListeners();
        await _save();
      } else {
        _logger.warning(
          'Nessuna configurazione e nessun default disponibile [$_source]',
          error: _source,
        );
      }
    } catch (e) {
      _logger.warning(
          'Errore nel caricamento configurazione decoratore [$_source] 🔌',
          error: e);
      // Fallback al default anche in caso d’errore
      final def = _registry.defaultDecorator;
      if (def != null) {
        _current = def;
        notifyListeners();
        await _save();
      }
    }
  }

  Future<void> _save() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      if (_current != null) {
        final jsonStr = jsonEncode(_current!.toJson());
        await prefs.setString(_storageKey, jsonStr);
      } else {
        // Non permettiamo stato "nessuno": fallback al default
        final def = _registry.defaultDecorator;
        if (def != null) {
          _current = def;
          final jsonStr = jsonEncode(def.toJson());
          await prefs.setString(_storageKey, jsonStr);
          notifyListeners();
        } else {
          await prefs.remove(_storageKey);
          _logger.warning(
            'Registry vuoto: rimosso storage senza default [$_source] 🧹',
          );
        }
      }
    } catch (e) {
      _logger.warning(
          'Errore nel salvataggio configurazione decoratore [$_source] 🔌',
          error: e);
    }
  }

  /// Reset al decoratore di default
  void reset() {
    // Intenzionalmente sincrono lato stato, persistenza async
    // (non blocca la UI)
    // ignore: discarded_futures
    setDefault();
  }
}

