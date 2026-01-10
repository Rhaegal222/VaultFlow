// lib/core/network/data/datasources/connectivity_datasource.dart

import 'package:vaultflow_app/core/network/connectivity/connectivity_adapter.dart';
import 'package:vaultflow_app/core/network/connectivity/connectivity_state.dart';

/// DataSource for connectivity operations
abstract class ConnectivityDataSource {
  Future<ConnectivityState> getCurrentState();
  Future<bool> hasConnectivity();
  Stream<ConnectivityState> get stateStream;
  Future<void> start();
  Future<void> stop();
}

/// Implementation using ConnectivityAdapter
class ConnectivityDataSourceImpl implements ConnectivityDataSource {
  final ConnectivityAdapter adapter;

  const ConnectivityDataSourceImpl({required this.adapter});

  @override
  Future<ConnectivityState> getCurrentState() => adapter.current();

  @override
  Future<bool> hasConnectivity() => adapter.hasConnectivity();

  @override
  Stream<ConnectivityState> get stateStream => adapter.stream;

  @override
  Future<void> start() => adapter.start();

  @override
  Future<void> stop() => adapter.stop();
}

