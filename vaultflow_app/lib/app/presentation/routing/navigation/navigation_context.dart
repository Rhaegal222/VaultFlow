import 'package:vaultflow_app/app/presentation/routing/app_route_node.dart';

/// Gestisce la struttura gerarchica delle rotte dell'applicazione.
/// Questa classe viene inizializzata una sola volta con l'albero delle rotte
/// e fornisce metodi per interrogare le relazioni tra i percorsi,
/// come la ricerca dell'antenato principale o la direzione di una transizione,
/// essenziali per la logica di navigazione (es. AppShell) e le animazioni.
class NavigationContext {
  final Map<String, int> _routeLevels = {};
  final Map<String, String?> _routeParents = {};
  final Map<String, List<String>> _routeChildren = {};
  String? _previousRoutePath;

  /// Costruisce la gerarchia delle rotte a partire da una lista di [AppRouteNode].
  /// Questo metodo va chiamato una sola volta all'avvio del router.
  void buildHierarchy(List<AppRouteNode> routeTree) {
    _routeLevels.clear();
    _routeParents.clear();
    _routeChildren.clear();

    for (final node in routeTree) {
      _processNode(node, null, 0);
    }
  }

  /// Processa ricorsivamente un nodo per popolarne le relazioni gerarchiche.
  void _processNode(AppRouteNode node, String? parentPath, int level) {
    final String currentPath = _buildFullPath(parentPath, node.path);

    _routeLevels[currentPath] = level;
    _routeParents[currentPath] = parentPath;

    if (parentPath != null) {
      _routeChildren[parentPath] = (_routeChildren[parentPath] ?? [])
        ..add(currentPath);
    }

    for (final child in node.children) {
      _processNode(child, currentPath, level + 1);
    }
  }

  /// Costruisce il percorso completo di una rotta unendo il parent path con il segmento corrente.
  String _buildFullPath(String? parentPath, String currentSegment) {
    if (parentPath == null) {
      return currentSegment.startsWith('/')
          ? currentSegment
          : '/$currentSegment';
    }

    if (currentSegment.startsWith('/')) {
      return currentSegment; // Il path è assoluto, ignora il genitore.
    }

    return parentPath.endsWith('/')
        ? '$parentPath$currentSegment'
        : '$parentPath/$currentSegment';
  }

  /// Ritorna una lista di tutti i discendenti di un dato percorso.
  List<String> getAllDescendants(String path) {
    final descendants = <String>[];
    final children = _routeChildren[path] ?? [];
    for (final child in children) {
      descendants.add(child);
      descendants.addAll(getAllDescendants(child));
    }
    return descendants;
  }

  /// Trova la rotta radice (livello 0) a cui un dato percorso appartiene.
  /// Essenziale per la bottom navigation.
  String? getRootAncestor(String path) {
    String? current = path;
    String? parent = _routeParents[current];

    while (parent != null) {
      current = parent;
      parent = _routeParents[current];
    }

    return current;
  }

  /// Determina la direzione della transizione tra due percorsi (es. da genitore a figlio).
  TransitionDirection getTransitionDirection(String fromPath, String toPath) {
    final fromLevel = _routeLevels[fromPath] ?? 0;
    final toLevel = _routeLevels[toPath] ?? 0;

    if (_isDirectParentChild(fromPath, toPath)) {
      return fromLevel < toLevel
          ? TransitionDirection.parentToChild
          : TransitionDirection.childToParent;
    }

    final commonAncestor = _findCommonAncestor(fromPath, toPath);
    if (commonAncestor != null) {
      return fromLevel < toLevel
          ? TransitionDirection.parentToChild
          : TransitionDirection.childToParent;
    }

    return TransitionDirection.sameLevel;
  }

  bool _isDirectParentChild(String path1, String path2) {
    return _routeParents[path1] == path2 ||
        _routeParents[path2] == path1 ||
        (_routeChildren[path1]?.contains(path2) ?? false) ||
        (_routeChildren[path2]?.contains(path1) ?? false);
  }

  String? _findCommonAncestor(String path1, String path2) {
    final ancestors1 = _getAncestors(path1);
    final ancestors2 = _getAncestors(path2);

    for (final ancestor in ancestors1) {
      if (ancestors2.contains(ancestor)) {
        return ancestor;
      }
    }
    return null;
  }

  List<String> _getAncestors(String path) {
    final ancestors = <String>[path];
    String? current = path;
    while (current != null) {
      current = _routeParents[current];
      if (current != null) {
        ancestors.add(current);
      }
    }
    return ancestors;
  }

  /// Aggiorna il percorso precedente per calcolare la direzione della transizione.
  void updatePreviousRoute(String routePath) {
    _previousRoutePath = routePath;
  }

  /// Calcola la direzione della transizione corrente basandosi sul percorso precedente.
  TransitionDirection getCurrentTransitionDirection(String currentPath) {
    if (_previousRoutePath == null) {
      return TransitionDirection.sameLevel;
    }
    return getTransitionDirection(_previousRoutePath!, currentPath);
  }
}

/// Enum che definisce la direzione di una transizione di rotta.
enum TransitionDirection {
  parentToChild(1),
  childToParent(-1),
  sameLevel(0);

  const TransitionDirection(this.value);
  final int value;
}

/// Estensione per mappare la direzione a un valore numerico per le animazioni.
extension TransitionDirectionExtension on TransitionDirection {
  int get animationDirection => value;
}

