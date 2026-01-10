// lib/core/adapters/connectivity/connectivity_adapter.dart

import 'dart:async';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'connectivity_state.dart';
import 'connectivity_types.dart';

/// Adapter per connettività di rete
class ConnectivityAdapter {
  final Connectivity _impl = Connectivity();
  final _controller = StreamController<ConnectivityState>.broadcast();
  StreamSubscription<List<ConnectivityResult>>? _sub;
  ConnectivityState? _last;

  /// Stream degli stati normalizzati (broadcast)
  Stream<ConnectivityState> get stream => _controller.stream;

  /// Ultimo stato osservato (se disponibile)
  ConnectivityState? get last => _last;

  /// Comodità sincrona
  bool get isOnline => _last?.hasNetwork ?? false;

  /// Comodità async: vero se c'è almeno una rete attiva e la modalitá aereo è disattivata
  Future<bool> hasConnectivity() async {
    final state = await current();
    return state.hasNetwork &&
        !state.isAirplaneMode &&
        (state.type == ConnectivityType.wifi ||
            state.type == ConnectivityType.mobile ||
            state.type == ConnectivityType.ethernet);
  }

  /// Stato corrente letto on-demand (compatibile connectivity_plus 6.x)
  Future<ConnectivityState> current() async {
    final results = await _impl.checkConnectivity();
    final normalized = _normalize(results);
    _last = normalized;
    return normalized;
  }

  /// Avvia l'ascolto dei cambi di rete
  Future<void> start() async {
    if (_sub != null) return;

    // Emetti subito lo stato corrente
    _last = await current();
    _controller.add(_last!);

    _sub = _impl.onConnectivityChanged.listen((results) {
      final next = _normalize(results);
      _last = next;
      _controller.add(next);
    });
  }

  /// Ferma l'ascolto e libera risorse
  Future<void> stop() async {
    await _sub?.cancel();
    _sub = null;
  }

  /// Chiude definitivamente lo stream
  Future<void> dispose() async {
    await stop();
    await _controller.close();
  }

  /// Normalizza una lista di interfacce attive in un singolo stato
  /// Regole:
  /// - Lista vuota o solo [none] → no network
  /// - Priorità: wifi > ethernet > mobile > vpn > other
  ConnectivityState _normalize(List<ConnectivityResult> results) {
    final hasNet =
        results.isNotEmpty && results.any((r) => r != ConnectivityResult.none);

    ConnectivityResult pick() {
      bool has(ConnectivityResult r) => results.contains(r);
      if (has(ConnectivityResult.wifi)) return ConnectivityResult.wifi;
      if (has(ConnectivityResult.ethernet)) return ConnectivityResult.ethernet;
      if (has(ConnectivityResult.mobile)) return ConnectivityResult.mobile;
      if (has(ConnectivityResult.vpn)) return ConnectivityResult.vpn;
      if (has(ConnectivityResult.other)) return ConnectivityResult.other;
      return ConnectivityResult.none;
    }

    final chosen = pick();

    final isAir = results.contains(ConnectivityResult.none);

    return ConnectivityState(
      type: _mapType(chosen),
      hasNetwork: hasNet,
      isAirplaneMode: isAir,
      raw: results,
    );
  }

  ConnectivityType _mapType(ConnectivityResult r) {
    switch (r) {
      case ConnectivityResult.wifi:
        return ConnectivityType.wifi;
      case ConnectivityResult.mobile:
        return ConnectivityType.mobile;
      case ConnectivityResult.ethernet:
        return ConnectivityType.ethernet;
      case ConnectivityResult.vpn:
        return ConnectivityType.vpn;
      case ConnectivityResult.other:
        return ConnectivityType.other;
      case ConnectivityResult.none:
      default:
        return ConnectivityType.none;
    }
  }
}
