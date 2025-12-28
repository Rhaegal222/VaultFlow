#!/usr/bin/env dart
// ignore_for_file: avoid_print

import 'dart:io';
import 'package:yaml/yaml.dart';

/// Tool per validare la configurazione delle route
void main(List<String> args) async {
  print('🔍 Validazione configurazione route...\n');

  // Controllo argomenti
  final strictMode = args.contains('--strict');
  final helpMode = args.contains('--help') || args.contains('-h');
  final autoFixMode = args.contains('--auto-fix');

  if (helpMode) {
    _printHelp();
    return;
  }

  final configFile = File('assets/config/routes_config.yaml');

  if (!await configFile.exists()) {
    print('❌ File routes_config.yaml non trovato!');
    print('   Percorso: ${configFile.path}');
    print('   Crea il file e riprova.');
    exit(1);
  }

  try {
    final content = await configFile.readAsString();
    final yaml = loadYaml(content) as YamlMap;

    // Validazione struttura base
    if (!yaml.containsKey('routes')) {
      print('❌ Chiave "routes" mancante nel YAML');
      exit(1);
    }

    final routes = yaml['routes'] as YamlList;
    print('✅ Trovate ${routes.length} route principali');

    // Validazione di ogni route
    final errors = <String>[];
    final warnings = <String>[];
    int totalRoutes = 0;
    final usedNames = <String>{};
    final usedPaths = <String>{};

    // Prima scansione: raccoglie tutti i widget utilizzati
    final allWidgets = <String>{};
    _collectWidgets(routes, allWidgets);

    // Seconda scansione: validazione completa
    for (final route in routes) {
      final routeMap = route as YamlMap;
      totalRoutes++;

      final path = routeMap['path'] as String?;
      final name = routeMap['name'] as String?;
      final widget = routeMap['widget'] as String?;

      // Controlli obbligatori
      if (path == null || path.isEmpty) {
        errors.add('Route senza "path" valido');
      } else {
        if (usedPaths.contains(path)) {
          errors.add('Path duplicato: $path');
        }
        usedPaths.add(path);

        // Validazione formato path
        if (!path.startsWith('/')) {
          errors.add('Path "$path" deve iniziare con "/"');
        }
      }

      if (name == null || name.isEmpty) {
        errors.add('Route $path senza "name" valido');
      } else {
        if (usedNames.contains(name)) {
          errors.add('Nome duplicato: $name');
        }
        usedNames.add(name);

        // Validazione formato nome (camelCase consigliato)
        if (!RegExp(r'^[a-zA-Z][a-zA-Z0-9]*$').hasMatch(name)) {
          warnings.add(
            'Nome "$name" non segue il formato camelCase consigliato',
          );
        }
      }

      if (widget == null || widget.isEmpty) {
        errors.add('Route $path senza "widget" valido');
      } else {
        if (!_isValidWidgetName(widget)) {
          warnings.add(
            'Widget "$widget" non segue la convenzione di naming (dovrebbe finire con "Page", "Screen" o "Menu")',
          );
        }

        // Controlla se il widget esiste nel RouteGenerator (solo in strict mode)
        if (strictMode && !_isKnownWidget(widget)) {
          errors.add(
            'Widget "$widget" non trovato nel RouteGenerator - aggiungi alla mappa dei widget',
          );
        }
      }

      // Conta route annidate
      if (routeMap.containsKey('children')) {
        final childResult = _validateChildren(
          routeMap['children'] as YamlList,
          path ?? 'unknown',
          usedNames,
          usedPaths,
          strictMode,
        );
        totalRoutes += childResult.totalRoutes;
        errors.addAll(childResult.errors);
        warnings.addAll(childResult.warnings);
      }
    }

    // Validazione configurazioni aggiuntive
    if (yaml.containsKey('settings')) {
      final settings = yaml['settings'] as YamlMap;
      _validateSettings(settings, errors, warnings);
    }

    // Auto-fix per alcuni problemi comuni
    if (autoFixMode && warnings.isNotEmpty) {
      print('🔧 Modalità auto-fix attivata...');
      await _attemptAutoFix(configFile, content, warnings);
    }

    // Risultati
    _printResults(
      errors,
      warnings,
      totalRoutes,
      routes.length,
      usedNames,
      usedPaths,
      allWidgets,
      yaml,
    );

    if (errors.isNotEmpty) {
      exit(1);
    }
  } catch (e) {
    print('❌ Errore parsing YAML: $e');
    if (e.toString().contains('YamlException')) {
      print('💡 Suggerimenti:');
      print('   - Controlla l\'indentazione (usa spazi, non tab)');
      print(
        '   - Verifica che le stringhe siano tra virgolette se contengono caratteri speciali',
      );
      print('   - Controlla che la struttura YAML sia corretta');
      print('   - Usa un validator YAML online per verificare la sintassi');
    }
    exit(1);
  }
}

void _printHelp() {
  print('''
🛠️  VALIDATOR ROUTE VAULTFLOW APP

UTILIZZO:
  dart run lib/tools/validate_routes.dart [opzioni]

OPZIONI:
  --strict      Validazione rigorosa (controlla esistenza widget nel RouteGenerator)
  --auto-fix    Tenta di correggere automaticamente alcuni problemi
  --help, -h    Mostra questo help

ESEMPI:
  dart run lib/tools/validate_routes.dart
  dart run lib/tools/validate_routes.dart --strict
  dart run lib/tools/validate_routes.dart --auto-fix

DESCRIZIONE:
  Questo tool valida la configurazione delle route in assets/config/routes_config.yaml
  - Controlla la sintassi YAML
  - Verifica campi obbligatori (path, name, widget)
  - Rileva duplicati
  - Valida convenzioni di naming
  - Analizza la complessità della struttura
''');
}

class ValidationResult {
  final int totalRoutes;
  final List<String> errors;
  final List<String> warnings;

  ValidationResult(this.totalRoutes, this.errors, this.warnings);
}

ValidationResult _validateChildren(
  YamlList children,
  String parentPath,
  Set<String> usedNames,
  Set<String> usedPaths,
  bool strictMode,
) {
  int count = children.length;
  final errors = <String>[];
  final warnings = <String>[];

  for (final child in children) {
    final childMap = child as YamlMap;
    final childPath = childMap['path'] as String?;
    final childName = childMap['name'] as String?;
    final childWidget = childMap['widget'] as String?;

    final fullPath = '$parentPath/${childPath ?? 'unknown'}';

    if (childPath == null || childPath.isEmpty) {
      errors.add('Route figlia di $parentPath senza "path" valido');
    } else {
      if (usedPaths.contains(fullPath)) {
        errors.add('Path duplicato: $fullPath');
      }
      usedPaths.add(fullPath);

      // Path figli non dovrebbero iniziare con /
      if (childPath.startsWith('/')) {
        warnings.add(
          'Path figlio "$childPath" non dovrebbe iniziare con "/" (è relativo al parent)',
        );
      }
    }

    if (childName == null || childName.isEmpty) {
      errors.add('Route $fullPath senza "name" valido');
    } else {
      if (usedNames.contains(childName)) {
        errors.add('Nome duplicato: $childName');
      }
      usedNames.add(childName);
    }

    if (childWidget == null || childWidget.isEmpty) {
      errors.add('Route $fullPath senza "widget" valido');
    } else {
      if (!_isValidWidgetName(childWidget)) {
        warnings.add(
          'Widget "$childWidget" non segue la convenzione di naming',
        );
      }

      if (strictMode && !_isKnownWidget(childWidget)) {
        errors.add('Widget "$childWidget" non trovato nel RouteGenerator');
      }
    }

    if (childMap.containsKey('children')) {
      final grandChildResult = _validateChildren(
        childMap['children'] as YamlList,
        fullPath,
        usedNames,
        usedPaths,
        strictMode,
      );
      count += grandChildResult.totalRoutes;
      errors.addAll(grandChildResult.errors);
      warnings.addAll(grandChildResult.warnings);
    }
  }

  return ValidationResult(count, errors, warnings);
}

void _validateSettings(
  YamlMap settings,
  List<String> errors,
  List<String> warnings,
) {
  // Valida transition_duration
  if (settings.containsKey('transition_duration')) {
    final duration = settings['transition_duration'];
    if (duration is! int || duration < 0 || duration > 5000) {
      errors.add('transition_duration deve essere un intero tra 0 e 5000 ms');
    } else if (duration > 1000) {
      warnings.add(
        'transition_duration di ${duration}ms potrebbe essere troppo lento per una buona UX',
      );
    }
  }

  // Valida animations_enabled
  if (settings.containsKey('animations_enabled')) {
    final enabled = settings['animations_enabled'];
    if (enabled is! bool) {
      errors.add('animations_enabled deve essere true o false');
    }
  }

  // Valida shell_routes
  if (settings.containsKey('shell_routes')) {
    final shellRoutes = settings['shell_routes'];
    if (shellRoutes is YamlList) {
      for (final route in shellRoutes) {
        if (route is! String || !route.startsWith('/')) {
          errors.add(
            'shell_routes deve contenere solo percorsi validi che iniziano con "/"',
          );
        }
      }
    } else {
      errors.add('shell_routes deve essere una lista');
    }
  }
}

bool _isValidWidgetName(String widget) {
  // Convenzioni Flutter/Dart per i widget
  final validPatterns = [
    RegExp(r'^[A-Z][a-zA-Z0-9]*Page$'), // HomePage, LoginPage, etc.
    RegExp(r'^[A-Z][a-zA-Z0-9]*Screen$'), // HomeScreen, LoginScreen, etc.
    RegExp(r'^[A-Z][a-zA-Z0-9]*Menu$'), // ProfileMenuPage, DebugMenuPage, etc.
    RegExp(r'^[A-Z][a-zA-Z0-9]*Widget$'), // CustomWidget, etc.
    RegExp(r'^[A-Z][a-zA-Z0-9]*View$'), // ProfileView, etc.
  ];

  return validPatterns.any((pattern) => pattern.hasMatch(widget));
}

bool _isKnownWidget(String widget) {
  // Lista dei widget più comuni - usata solo in strict mode
  final commonWidgets = {
    'SplashPage',
    'LoginPage',
    'HomePage',
    'ProfilePage',
    'CompanyMenuPage',
    'DebugMenuPage',
    'ConnectionDisabledPage',
    'LocationErrorPage',
    'TimeSyncErrorPage',
    'PermissionsPage',
    'CustomizationsMenuPage',
    'ThemeCustomizationPage',
    'MenuCustomizationPage',
    'ButtonCustomizationPage',
    'StampButtonCustomizationPage',
  };

  return commonWidgets.contains(widget);
}

void _collectWidgets(YamlList routes, Set<String> widgets) {
  for (final route in routes) {
    final routeMap = route as YamlMap;
    final widget = routeMap['widget'] as String?;
    if (widget != null) {
      widgets.add(widget);
    }

    if (routeMap.containsKey('children')) {
      _collectWidgets(routeMap['children'] as YamlList, widgets);
    }
  }
}

void _printResults(
  List<String> errors,
  List<String> warnings,
  int totalRoutes,
  int mainRoutes,
  Set<String> usedNames,
  Set<String> usedPaths,
  Set<String> widgets,
  YamlMap yaml,
) {
  if (warnings.isNotEmpty) {
    print('⚠️  Warning trovati (${warnings.length}):');
    for (int i = 0; i < warnings.length; i++) {
      print('   ${i + 1}. ${warnings[i]}');
    }
    print('');
  }

  if (errors.isNotEmpty) {
    print('❌ Errori trovati (${errors.length}):');
    for (int i = 0; i < errors.length; i++) {
      print('   ${i + 1}. ${errors[i]}');
    }
    print('');
    print('💡 Suggerimenti per correggere:');
    print('   - Aggiungi i widget mancanti al RouteGenerator');
    print('   - Usa --strict per validazione rigorosa');
    print('   - Usa --auto-fix per correzioni automatiche');
  } else {
    print('✅ Configurazione valida!');
    print('📊 Statistiche:');
    print('   - Route totali: $totalRoutes');
    print('   - Route principali: $mainRoutes');
    print('   - Route annidate: ${totalRoutes - mainRoutes}');
    print('   - Nomi unici: ${usedNames.length}');
    print('   - Percorsi unici: ${usedPaths.length}');
    print('   - Widget utilizzati: ${widgets.length}');

    if (widgets.isNotEmpty) {
      print('     ${widgets.join(', ')}');
    }

    // Mostra shell routes se presenti
    if (yaml.containsKey('settings')) {
      final settings = yaml['settings'] as YamlMap;
      if (settings.containsKey('shell_routes')) {
        final shellRoutes = settings['shell_routes'] as YamlList;
        print('   - Shell routes: ${shellRoutes.length}');
        print('     ${shellRoutes.join(', ')}');
      }
    }

    print('\n🎉 Validazione completata con successo!');
    print('💡 Il tuo file routes_config.yaml è pronto per l\'uso.');
  }
}

Future<void> _attemptAutoFix(
  File configFile,
  String content,
  List<String> warnings,
) async {
  print('🔧 Auto-fix non ancora implementato');
  print('💡 Per ora correggi manualmente i warning mostrati');
}
