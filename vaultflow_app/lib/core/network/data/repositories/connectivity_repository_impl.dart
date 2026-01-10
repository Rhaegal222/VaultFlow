// lib/core/network/data/repositories/connectivity_repository_impl.dart

import 'package:vaultflow_app/core/network/data/datasources/connectivity_datasource.dart';
import 'package:vaultflow_app/core/network/domain/entities/connectivity_status.dart';
import 'package:vaultflow_app/core/network/domain/repositories/connectivity_repository.dart';

class ConnectivityRepositoryImpl implements ConnectivityRepository {
  final ConnectivityDataSource dataSource;

  const ConnectivityRepositoryImpl({required this.dataSource});

  @override
  Future<ConnectivityStatus> getCurrentStatus() async {
    final state = await dataSource.getCurrentState();
    return ConnectivityStatus(
      type: state.type,
      hasNetwork: state.hasNetwork,
      isAirplaneMode: state.isAirplaneMode,
      timestamp: DateTime.now(),
    );
  }

  @override
  Future<bool> hasConnectivity() => dataSource.hasConnectivity();

  @override
  Stream<ConnectivityStatus> get statusStream {
    return dataSource.stateStream.map(
      (state) => ConnectivityStatus(
        type: state.type,
        hasNetwork: state.hasNetwork,
        isAirplaneMode: state.isAirplaneMode,
        timestamp: DateTime.now(),
      ),
    );
  }

  @override
  Future<void> startMonitoring() => dataSource.start();

  @override
  Future<void> stopMonitoring() => dataSource.stop();
}

