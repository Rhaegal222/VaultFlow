// tools/build_routes.dart
// ignore_for_file: depend_on_referenced_packages, avoid_print

import 'dart:io';
import 'package:path/path.dart' as p;
import 'package:yaml/yaml.dart';

/// ------------------------------------------------------------
///  Repo root detection
/// ------------------------------------------------------------
Directory _findRepoRoot() {
  var dir = Directory.current;
  for (var i = 0; i < 10; i++) {
    final pubspec = File(p.join(dir.path, 'pubspec.yaml'));
    final libDir = Directory(p.join(dir.path, 'lib'));
    if (pubspec.existsSync() && libDir.existsSync()) return dir;
    final parent = dir.parent;
    if (parent.path == dir.path) break;
    dir = parent;
  }
  throw StateError('Impossibile determinare la root del progetto.');
}

String _readPackageName(File pubspec) {
  final yaml = loadYaml(pubspec.readAsStringSync()) as YamlMap;
  final name = yaml['name']?.toString();
  if (name == null || name.isEmpty) {
    throw StateError('Campo "name" mancante in pubspec.yaml');
  }
  return name;
}

/// ------------------------------------------------------------
///  Route Info Model
/// ------------------------------------------------------------
class RouteInfo {
  final String yamlPath;
  final String yamlName;
  final String widgetName;
  final String widgetFilePath; // package:...
  final int level;
  final RouteInfo? parent;

  final String? auth; // public | private | null
  final List<String> ownGuards; // dal nodo YAML
  final List<String> effectiveGuards; // dopo mapping+eredità+dedup

  final List<RouteInfo> children = [];

  RouteInfo({
    required this.yamlPath,
    required this.yamlName,
    required this.widgetName,
    required this.widgetFilePath,
    required this.level,
    required this.parent,
    required this.auth,
    required this.ownGuards,
    required this.effectiveGuards,
  });

  String get relativePath =>
      yamlPath.startsWith('/') ? yamlPath.substring(1) : yamlPath;

  String get fullPath {
    if (level == 0) return yamlPath;
    final parentFull = parent!.fullPath;
    final joined = p.join(parentFull, relativePath).replaceAll('\\', '/');
    return joined.startsWith('/') ? joined : '/$joined';
  }
}

/// ------------------------------------------------------------
///  File cache & Widget Discovery
/// ------------------------------------------------------------
final Map<String, String> _fileCache = {};
late String _packageName;
late Directory _repoRoot;

Future<void> _createFileCache(List<String> absDirs) async {
  print('🔎 Scansione directory widget…');
  var count = 0;
  final classRegex = RegExp(r'class\s+([a-zA-Z0-9_]+)\s+extends\s+');

  for (final abs in absDirs) {
    final d = Directory(abs);
    if (!d.existsSync()) continue;
    await for (final ent in d.list(recursive: true, followLinks: false)) {
      if (ent is! File || !ent.path.endsWith('.dart')) continue;

      // Skip generated files
      if (ent.path.endsWith('.g.dart') || ent.path.endsWith('.freezed.dart')) {
        continue;
      }

      final libPrefix = p.normalize(p.join(_repoRoot.path, 'lib'));
      final norm = p.normalize(ent.path);
      if (!norm.startsWith(libPrefix)) continue;

      final relFromLib =
          norm.substring(libPrefix.length + 1).replaceAll('\\', '/');
      final packagePath = 'package:$_packageName/$relFromLib';

      try {
        final content = await ent.readAsString();
        final matches = classRegex.allMatches(content);
        for (final m in matches) {
          final className = m.group(1);
          if (className != null) {
            _fileCache[className] = packagePath;
          }
        }
        count++;
      } catch (e) {
        print('⚠️ Errore lettura file ${ent.path}: $e');
      }
    }
  }
  print('✅ Indicizzati $count file. Cache: ${_fileCache.length} chiavi.');
}

String? _findWidgetPath(String widgetName) {
  return _fileCache[widgetName];
}

/// ------------------------------------------------------------
///  YAML parsing & enrichment
/// ------------------------------------------------------------

/// Mappatura di alcune top-level route verso costanti "comode".
const Map<String, String> _topPathToConst = {
  '/': 'loading',
  '/login': 'login',
  '/error-connection': 'errorConnection',
  '/error-location': 'errorLocation',
  '/error-location-permission': 'errorLocationPermission',
  '/error-server-unreachable': 'errorServerUnreachable',
  '/error-time': 'errorTime',
  '/dashboard': 'dashboard',
  '/company': 'company',
  '/profile': 'profile',
  '/debug': 'debug',
};

List<String> _normalizeGuards(Iterable<String> guards) {
  final seen = <String>{};

  final List<String> sys = []; // "system"
  final List<String> auth = []; // "auth:*"
  final List<String> err = []; // "error:*"
  final List<String> other = []; // devOnly, role, feature_flag, ecc.

  for (final g in guards) {
    final key = g.trim();
    if (key.isEmpty || seen.contains(key)) continue;
    seen.add(key);

    if (key == 'system') {
      sys.add(key);
    } else if (key.startsWith('auth:')) {
      auth.add(key);
    } else if (key.startsWith('error:')) {
      err.add(key);
    } else {
      other.add(key);
    }
  }
  // Ordine stabilizzato: system → auth → error → other
  return [...sys, ...auth, ...err, ...other];
}

List<String> _computeEffectiveGuards({
  required RouteInfo? parent,
  required String? auth,
  required List<String> ownGuards,
  required String fullPath,
}) {
  // eredita dal parent
  final inherited = parent?.effectiveGuards ?? const <String>[];
  final acc = <String>[...inherited];

  // auth mapping (public -> auth:guest | private -> auth:required)
  if (auth != null) {
    acc.removeWhere((g) => g.startsWith('auth:'));
    if (auth == 'public') {
      acc.add('auth:guest');
    } else if (auth == 'private') {
      acc.add('auth:required');
    } else {
      print('⚠️ Valore auth sconosciuto su $fullPath: $auth');
    }
  }

  // unione con le guardie specificate sul nodo
  acc.addAll(ownGuards);

  // Enforce "system" su rotte critiche (in caso non fosse già presente)
  const mustSystemOn = <String>{
    '/',
    '/error-connection',
    '/error-location',
    '/error-location-permission',
    '/error-server-unreachable',
    '/error-time',
  };
  if (mustSystemOn.contains(fullPath) && !acc.contains('system')) {
    acc.add('system');
  }

  // normalizza (ordine, dedup, clustering)
  return _normalizeGuards(acc);
}

List<RouteInfo> _parseAndEnrichNodes(List nodes, {RouteInfo? parent}) {
  final List<RouteInfo> out = [];
  final level = parent?.level ?? -1;

  for (final node in nodes) {
    if (node is! YamlMap) continue;

    final path = node['path']?.toString() ?? '';
    final name = node['name']?.toString() ?? '';
    final widget = node['widget']?.toString() ?? '';
    final auth = node['auth']?.toString();
    final guardsRaw = (node['guards'] as YamlList?)
            ?.nodes
            .map((n) => n.toString())
            .toList() ??
        const <String>[];

    if (path.isEmpty || name.isEmpty || widget.isEmpty) {
      print('⚠️ Nodo non valido (manca path/name/widget): $node');
      continue;
    }

    final filePath = _findWidgetPath(widget);
    if (filePath == null) {
      print(
        '❌ Widget non indicizzato: $widget '
        '(atteso file contenente class $widget)',
      );
      continue;
    }

    final provisional = RouteInfo(
      yamlPath: path,
      yamlName: name,
      widgetName: widget,
      widgetFilePath: filePath,
      level: level + 1,
      parent: parent,
      auth: auth,
      ownGuards: guardsRaw,
      effectiveGuards: const [],
    );

    final effective = _computeEffectiveGuards(
      parent: parent,
      auth: auth,
      ownGuards: guardsRaw,
      fullPath: provisional.fullPath,
    );

    final info = RouteInfo(
      yamlPath: path,
      yamlName: name,
      widgetName: widget,
      widgetFilePath: filePath,
      level: level + 1,
      parent: parent,
      auth: auth,
      ownGuards: guardsRaw,
      effectiveGuards: effective,
    );

    final children = (node['children'] as YamlList?)?.nodes ?? const [];
    info.children.addAll(_parseAndEnrichNodes(children, parent: info));
    out.add(info);
  }
  return out;
}

Iterable<RouteInfo> _flatten(List<RouteInfo> nodes) sync* {
  for (final n in nodes) {
    yield n;
    yield* _flatten(n.children);
  }
}

String _composeFullConstFromNames(RouteInfo node) {
  final names = <String>[];
  RouteInfo? cur = node;
  while (cur != null) {
    names.insert(0, cur.yamlName);
    cur = cur.parent;
  }
  String cap(String s) => s.isEmpty ? s : s[0].toUpperCase() + s.substring(1);
  return names.first + names.skip(1).map(cap).join();
}

/// ------------------------------------------------------------
///  Codegen (pages barrel) → generated/app_pages.g.dart
/// ------------------------------------------------------------
String _emitPagesBarrelDart(Set<String> widgetImports) {
  final b = StringBuffer();
  b.writeln('// GENERATED CODE - DO NOT MODIFY BY HAND');
  b.writeln('// ignore_for_file: depend_on_referenced_packages');
  b.writeln('');
  for (final i in widgetImports.toList()..sort()) {
    b.writeln("export '$i';");
  }
  return b.toString();
}

/// ------------------------------------------------------------
///  Codegen (Routing Tree / Routes helper)
/// ------------------------------------------------------------
String _generateAppRoutesClassString(List<RouteInfo> routeTree) {
  final b = StringBuffer();
  final allNodes = _flatten(routeTree).toList();

  b.writeln('abstract class Routes {');
  b.writeln('  // --- TOP LEVEL & SHELL ROUTES ---');
  _topPathToConst.forEach((path, constName) {
    if (allNodes.any((n) => n.fullPath == path)) {
      b.writeln("  static const String $constName = '$path';");
    }
  });

  b.writeln('\n  // --- FULL PATHS ---');
  final nested = allNodes.where((r) => r.level > 0).toList();
  for (final r in nested) {
    final constName = _composeFullConstFromNames(r);
    b.writeln("  static const String $constName = '${r.fullPath}';");
  }

  b.writeln('\n  // --- RELATIVE PATHS (for nested navigation) ---');
  for (final r in nested) {
    b.writeln(
        "  static const String ${r.yamlName}Relative = '${r.relativePath}';");
  }

  b.writeln('\n  // --- ROUTE NAMES (for named navigation) ---');
  final names = allNodes.map((r) => r.yamlName).toSet().toList()..sort();
  for (final n in names) {
    final originalNode = allNodes.firstWhere((r) => r.yamlName == n);
    final constName = _composeFullConstFromNames(originalNode);
    b.writeln("  static const String ${constName}Name = '$n';");
  }

  b.writeln('\n  // --- GETTER ---');
  b.writeln(
      '  static List<RouteBase> get goRoutes => _buildGoRoutes(generatedRouteTree);');
  b.writeln('  static List<AppRouteNode> get routeTree => generatedRouteTree;');
  b.writeln('}');
  return b.toString();
}

String _generateRouteTreeString(List<RouteInfo> nodes) {
  final b = StringBuffer();
  for (final n in nodes) {
    final isTop = n.level == 0;
    final pathExpr = isTop
        ? 'Routes.${_topPathToConst[n.yamlPath] ?? n.yamlName}'
        : 'Routes.${n.yamlName}Relative';
    final nameExpr = 'Routes.${_composeFullConstFromNames(n)}Name';

    b.writeln('  AppRouteNode(');
    b.writeln('    path: $pathExpr,');
    b.writeln('    name: $nameExpr,');
    b.writeln('    builder: (_, __) => const ${n.widgetName}(),');
    if (n.children.isEmpty) {
      b.writeln('  ),');
    } else {
      b.writeln('    children: [');
      b.write(_generateRouteTreeString(n.children));
      b.writeln('    ],');
      b.writeln('  ),');
    }
  }
  return b.toString();
}

String _emitRoutingTreeDart(String packageName, List<RouteInfo> routeTree) {
  final b = StringBuffer();
  b.writeln('// GENERATED CODE - DO NOT MODIFY BY HAND');
  b.writeln(
      '// ignore_for_file: constant_identifier_names, prefer_const_constructors');
  b.writeln('');
  b.writeln("import 'package:flutter/material.dart';");
  b.writeln("import 'package:go_router/go_router.dart';");
  b.writeln(
      "import 'package:$packageName/app/presentation/routing/app_route_node.dart';");
  b.writeln(
      "import 'package:$packageName/app/presentation/routing/generated/app_pages.g.dart';");
  b.writeln(
      "import 'package:$packageName/app/presentation/routing/navigation/navigation_service.dart';");
  b.writeln('');
  b.writeln(_generateAppRoutesClassString(routeTree));
  b.writeln('');
  b.writeln("/// Struttura dati che rappresenta l'albero delle rotte.");
  b.writeln('final List<AppRouteNode> generatedRouteTree = [');
  b.write(_generateRouteTreeString(routeTree));
  b.writeln('];');
  b.writeln('');
  b.writeln(r'''
List<RouteBase> _buildGoRoutes(List<AppRouteNode> nodes) {
  return nodes.map((node) {
    return GoRoute(
      path: node.path,
      name: node.name,
      pageBuilder: (context, state) {
        return MaterialPage(
          key: state.pageKey,
          child: node.builder(context, state),
        );
      },
      routes: node.children.isNotEmpty ? _buildGoRoutes(node.children) : [],
    );
  }).toList();
}

extension GoRouterExtensions on BuildContext {
  void goToDashboard() => go(Routes.dashboard);
  void goToLogin() => go(Routes.login);
  void goToProfile() => go(Routes.profile);
  Future<void> goBackOrHome() async {
    final popped = await NavigationService.I.safePop(context: this);
    if (!popped) {
      NavigationService.I.goSafe(Routes.dashboard);
    }
  }

  String get currentRoute => GoRouterState.of(this).uri.path;
}''');
  return b.toString();
}

/// ------------------------------------------------------------
///  Codegen (Routing Manifest → guardie & error routes)
/// ------------------------------------------------------------
String _emitRoutingManifestDart(
  Map<String, List<String>> routeToGuards,
  Map<String, String> errorPaths,
) {
  final b = StringBuffer();
  b.writeln('// GENERATED CODE - DO NOT MODIFY BY HAND');
  b.writeln('// ignore_for_file: constant_identifier_names');
  b.writeln('');
  b.writeln('/// Mappa completa delle guardie per ciascuna rotta.');
  b.writeln('const Map<String, List<String>> routeGuards = {');
  final sortedKeys = routeToGuards.keys.toList()..sort();
  for (final k in sortedKeys) {
    final guards = routeToGuards[k]!;
    final list = guards.map((g) => "'$g'").join(', ');
    b.writeln("  '$k': [$list],");
  }
  b.writeln('};');
  b.writeln('');
  b.writeln('/// Mappa errori di sistema.');
  b.writeln('const Map<String, String> errorRoutes = {');
  final errKeys = errorPaths.keys.toList()..sort();
  for (final k in errKeys) {
    final v = errorPaths[k]!;
    b.writeln("  '$k': '$v',");
  }
  b.writeln('};');
  b.writeln('');
  b.writeln(
      'bool hasGuards(String fullPath) => routeGuards.containsKey(fullPath);');
  b.writeln('');
  b.writeln('/// Helpers usati dal router/guard-engine.');
  b.writeln(
      'List<String>? guardSpecsForPath(String fullPath) => routeGuards[fullPath];');
  b.writeln(
      "String? errorRouteFor(String issueCode) => errorRoutes[issueCode];");
  return b.toString();
}

/// ------------------------------------------------------------
///  YAML location helper
/// ------------------------------------------------------------
File _locateRoutesYaml(Directory repoRoot) {
  final primary =
      File(p.join(repoRoot.path, 'assets', 'config', 'routes_config.yaml'));
  if (primary.existsSync()) return primary;
  throw FileSystemException(
      "File di configurazione non trovato.", primary.path);
}

/// ------------------------------------------------------------
///  main
/// ------------------------------------------------------------
Future<void> main() async {
  final sw = Stopwatch()..start();

  final repo = _repoRoot = _findRepoRoot();
  final pubspec = File(p.join(repo.path, 'pubspec.yaml'));
  _packageName = _readPackageName(pubspec);

  print('📦 Package: $_packageName');
  print('📁 Repo root: ${repo.path}');

  await _createFileCache([
    p.join(repo.path, 'lib', 'app', 'presentation', 'pages'),
    p.join(repo.path, 'lib', 'features'),
  ]);

  final yamlFile = _locateRoutesYaml(repo);
  print('🗂️  YAML: ${p.relative(yamlFile.path, from: repo.path)}');
  final yaml = loadYaml(await yamlFile.readAsString()) as YamlMap;

  // Mappa errori → rotte (dal blocco "errors" del YAML)
  final errorsYaml = (yaml['errors'] as YamlMap?) ?? YamlMap();
  final errorPaths = <String, String>{
    for (final k in errorsYaml.keys) k.toString(): errorsYaml[k].toString(),
  };

  final routes = (yaml['routes'] as YamlList?)?.nodes;
  if (routes == null) {
    throw StateError("Chiave 'routes' assente nel YAML.");
  }

  // Parsing ed arricchimento
  final tree = _parseAndEnrichNodes(routes);

  // Import delle pagine (file "package:...")
  final widgetImports = _flatten(tree).map((r) => r.widgetFilePath).toSet();

  // Manifest guardie per fullPath

  // Infer error routes from guards if YAML 'errors' is missing or partial
  final inferredErrorPaths = _inferErrorsFromGuardSpecs(tree);
  inferredErrorPaths.forEach((code, path) {
    // keep explicit YAML mapping as priority
    errorPaths.putIfAbsent(code, () => path);
  });

  final routeGuardManifest = <String, List<String>>{
    for (final n in _flatten(tree)) n.fullPath: n.effectiveGuards,
  };

  // --- OUTPUT: tutti in lib/app/routing/generated/ ---
  final genDir =
      p.join(repo.path, 'lib', 'app', 'presentation', 'routing', 'generated');

  // 1) Barrel con le pagine
  final pagesBarrel = File(p.join(genDir, 'app_pages.g.dart'));
  await pagesBarrel.create(recursive: true);
  await pagesBarrel.writeAsString(_emitPagesBarrelDart(widgetImports));
  print('✅ Generato: ${p.relative(pagesBarrel.path, from: repo.path)}');

  // 2) Routing tree
  final routingTreeOut = File(p.join(genDir, 'routing_tree.g.dart'));
  await routingTreeOut.create(recursive: true);
  await routingTreeOut.writeAsString(_emitRoutingTreeDart(_packageName, tree));
  print('✅ Generato: ${p.relative(routingTreeOut.path, from: repo.path)}');

  // 3) Routing manifest (guardie + errorRoutes)
  final manifestOut = File(p.join(genDir, 'routing_manifest.g.dart'));
  await manifestOut.create(recursive: true);
  await manifestOut
      .writeAsString(_emitRoutingManifestDart(routeGuardManifest, errorPaths));
  print('✅ Generato: ${p.relative(manifestOut.path, from: repo.path)}');

  print('\n✨ Fatto in ${sw.elapsedMilliseconds}ms');
}

/// Infer error routes from guards like 'error:<code>' present on routes.
Map<String, String> _inferErrorsFromGuardSpecs(List<RouteInfo> tree) {
  final inferred = <String, String>{};
  for (final n in _flatten(tree)) {
    for (final g in n.effectiveGuards) {
      if (g.startsWith('error:')) {
        final code = g.substring('error:'.length).trim();
        if (code.isEmpty) continue;
        // do not override if already present
        inferred.putIfAbsent(code, () => n.fullPath);
      }
    }
  }
  return inferred;
}
