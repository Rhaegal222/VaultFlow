// lib/core/ui/style/decorators/core/decorator_registry.dart
import 'dart:collection';

import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

import 'decorator_base.dart';

/// Registry centrale per tutti i decoratori disponibili
class DecoratorRegistry {
  static final DecoratorRegistry _instance = DecoratorRegistry._internal();
  factory DecoratorRegistry() => _instance;
  DecoratorRegistry._internal();
  final LogMessageUseCase _logger = GetIt.I<LogMessageUseCase>();
  static const _source = 'DecoratorRegistry';

  /// ID/type del decoratore di default
  /// Assicurati che esista un Decorator registrato con type == 'clay'
  static const String kDefaultDecoratorType = 'clay';

  final List<DecoratorConfigBase> _decorators = [];
  final Map<String, Function(Map<String, dynamic>)> _deserializers = {};

  /// Lista di tutti i decoratori disponibili
  UnmodifiableListView<DecoratorConfigBase> get availableDecorators =>
      UnmodifiableListView(_decorators);

  /// Lista dei tipi disponibili
  List<String> get availableTypes => _decorators.map((d) => d.type).toList();

  /// Restituisce il decoratore di default:
  /// - prova 'clay'
  /// - altrimenti il primo registrato (se presente)
  DecoratorConfigBase? get defaultDecorator {
    final clay = getByType(kDefaultDecoratorType);
    if (clay != null) return clay;
    if (_decorators.isNotEmpty) return _decorators.first;
    _logger.warning(
      'Nessun decoratore registrato: default non disponibile',
      error: _source,
    );
    return null;
  }

  /// Versione "sicura" che restituisce sempre un decoratore valido se possibile.
  DecoratorConfigBase? getOrDefault([String? type]) {
    if (type == null) return defaultDecorator;
    return getByType(type) ?? defaultDecorator;
  }

  /// Registra un nuovo decoratore
  void register(
    DecoratorConfigBase decorator, {
    Function(Map<String, dynamic>)? deserializer,
  }) {
    if (!_decorators.any((d) => d.type == decorator.type)) {
      _decorators.add(decorator);
      if (deserializer != null) {
        _deserializers[decorator.type] = deserializer;
      }

      // Hint: se clay non è registrato avvisa (una volta che registri qualcosa)
      if (decorator.type != kDefaultDecoratorType &&
          getByType(kDefaultDecoratorType) == null) {
        _logger.warning(
          "Il decoratore di default '$kDefaultDecoratorType' non è ancora registrato. [$_source] ℹ️",
        );
      }
    }
  }

  /// Rimuove un decoratore
  void unregister(String type) {
    _decorators.removeWhere((d) => d.type == type);
    _deserializers.remove(type);
  }

  /// Ottiene un decoratore per tipo (null se assente)
  DecoratorConfigBase? getByType(String type) {
    try {
      return _decorators.firstWhere((d) => d.type == type);
    } catch (_) {
      return null;
    }
  }

  /// Deserializza un decoratore da JSON
  /// Fallback:
  ///   - se manca/è invalido `type` → default
  ///   - se deserializer assente/fallisce → default
  DecoratorConfigBase? fromJson(Map<String, dynamic> json) {
    final type = json['type'] as String?;
    if (type == null) {
      _logger.warning(
          'fromJson: field "type" mancante, uso default [$_source] 🔌');
      return defaultDecorator;
    }
    // altrimenti ritorna il default
    return getOrDefault(type);
  }

  /// Pulisce il registry (utile per testing)
  void clear() {
    _decorators.clear();
    _deserializers.clear();
  }

  /// Forza una ricarica (utile durante development)
  void refresh() {
    // Placeholder per future implementazioni di hot reload
  }
}

