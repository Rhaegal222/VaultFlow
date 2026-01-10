// lib/features/system_health/data/datasources/system_check_datasource.dart

import 'package:dio/dio.dart';
import 'package:vaultflow_app/core/network/domain/repositories/connectivity_repository.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';
import 'package:vaultflow_app/features/time/data/constants/time_endpoints.dart';
import 'package:vaultflow_app/features/time/domain/repositories/time_repository.dart';
import 'package:vaultflow_app/features/system_health/domain/entities/system_check_result.dart';
import 'package:vaultflow_app/features/system_health/domain/enums/check_id.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// DataSource for performing system checks
abstract class SystemCheckDataSource {
  Future<SystemCheckResult> checkConnectivity();
  Future<SystemCheckResult> checkServerReachability();
  Future<SystemCheckResult> checkTimeSync();
  Future<SystemCheckResult> checkLocation();
}

/// Implementation of SystemCheckDataSource
class SystemCheckDataSourceImpl implements SystemCheckDataSource {
  static const String _prefKeyMockTimeOffset = 'time_mock_offset_seconds';

  final ConnectivityRepository connectivityRepository;
  final Dio dio;
  final LocationRepository locationRepository;
  final TimeRepository timeRepository;
  final SharedPreferences sharedPreferences;

  const SystemCheckDataSourceImpl({
    required this.connectivityRepository,
    required this.dio,
    required this.locationRepository,
    required this.timeRepository,
    required this.sharedPreferences,
  });

  @override
  Future<SystemCheckResult> checkConnectivity() async {
    try {
      final hasConnectivity = await connectivityRepository.hasConnectivity();

      if (!hasConnectivity) {
        return SystemCheckResult.failure(
          CheckId.connectivity,
          'Nessuna connessione di rete',
        );
      }

      return SystemCheckResult.success(
        CheckId.connectivity,
        message: 'Connettività OK',
      );
    } catch (e) {
      return SystemCheckResult.failure(
        CheckId.connectivity,
        'Errore: $e',
      );
    }
  }

  @override
  Future<SystemCheckResult> checkServerReachability() async {
    try {
      await dio.get(TimeEndpoints.base);
      return SystemCheckResult.success(
        CheckId.serverReachability,
        message: 'Server raggiungibile',
      );
    } on DioException catch (e) {
      return SystemCheckResult.failure(
        CheckId.serverReachability,
        'Server non raggiungibile: ${e.message}',
      );
    } catch (e) {
      return SystemCheckResult.failure(
        CheckId.serverReachability,
        'Errore: $e',
      );
    }
  }

  @override
  Future<SystemCheckResult> checkTimeSync() async {
    // Skip time sync check if mock time offset is active (debug mode)
    final mockTimeOffset =
        sharedPreferences.getInt(_prefKeyMockTimeOffset) ?? 0;
    if (mockTimeOffset != 0) {
      return SystemCheckResult.success(
        CheckId.timeSync,
        message: 'Orario sincronizzato (mock time attivo)',
      );
    }

    try {
      final response = await dio.post(
        TimeEndpoints.compare,
        data: {'client_time': timeRepository.now.toUtc().toIso8601String()},
      );

      final data = response.data['data'] as Map<String, dynamic>;
      final isSynced = data['is_synced'] as bool? ?? false;

      if (!isSynced) {
        final diffSeconds = data['difference_seconds'] as int? ?? 0;
        final threshold = data['sync_threshold_seconds'] as int? ?? 300;
        final clientAhead = data['client_ahead'] as bool? ?? false;

        return SystemCheckResult.failure(
          CheckId.timeSync,
          'Orario non sincronizzato: diff=${diffSeconds}s (threshold=${threshold}s, client ${clientAhead ? 'ahead' : 'behind'})',
        );
      }

      return SystemCheckResult.success(
        CheckId.timeSync,
        message: 'Orario sincronizzato',
      );
    } on DioException catch (e) {
      return SystemCheckResult.failure(
        CheckId.timeSync,
        'Errore sincronizzazione: ${e.message}',
      );
    } catch (e) {
      return SystemCheckResult.failure(
        CheckId.timeSync,
        'Errore: $e',
      );
    }
  }

  @override
  Future<SystemCheckResult> checkLocation() async {
    try {
      final isEnabledResult = await locationRepository.isLocationEnabled();

      return isEnabledResult.fold(
        (failure) => SystemCheckResult.failure(
          CheckId.location,
          'Errore verifica servizi: ${failure.message}',
        ),
        (isEnabled) {
          if (!isEnabled) {
            return SystemCheckResult.failure(
              CheckId.location,
              'Servizi di localizzazione disattivati',
            );
          }

          // Services are ON, now check PERMISSION
          return _checkLocationPermission();
        },
      );
    } catch (e) {
      return SystemCheckResult.failure(
        CheckId.location,
        'Errore: $e',
      );
    }
  }

  Future<SystemCheckResult> _checkLocationPermission() async {
    final hasPermissionResult = await locationRepository.checkPermission();

    return hasPermissionResult.fold(
      (failure) => SystemCheckResult.failure(
        CheckId.locationPermission,
        'Errore verifica permessi: ${failure.message}',
      ),
      (hasPermission) {
        if (!hasPermission) {
          return SystemCheckResult.failure(
            CheckId.locationPermission,
            'Permessi di localizzazione non concessi o insufficienti (richiesto almeno "Mentre usi l\'app")',
          );
        }

        return SystemCheckResult.success(
          CheckId.locationPermission,
          message: 'Location OK',
        );
      },
    );
  }
}

