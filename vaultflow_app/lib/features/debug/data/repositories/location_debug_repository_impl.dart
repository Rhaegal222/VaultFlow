import 'dart:async';

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/features/debug/data/datasources/location_debug_local_data_source.dart';
import 'package:vaultflow_app/features/debug/data/datasources/location_debug_remote_data_source.dart';
import 'package:vaultflow_app/features/debug/domain/entities/location_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/location_debug_repository.dart';

class LocationDebugRepositoryImpl implements LocationDebugRepository {
  final LocationDebugLocalDataSource _localDataSource;
  final LocationDebugRemoteDataSource _remoteDataSource;

  final _controller = StreamController<LocationDebugInfo>.broadcast();
  LocationDebugInfo _currentInfo = const LocationDebugInfo();

  LocationDebugRepositoryImpl({
    required LocationDebugLocalDataSource localDataSource,
    required LocationDebugRemoteDataSource remoteDataSource,
  })  : _localDataSource = localDataSource,
        _remoteDataSource = remoteDataSource;

  @override
  Stream<LocationDebugInfo> get locationStream => _controller.stream;

  @override
  Future<Either<Failure, void>> initialize() async {
    try {
      await _localDataSource.startTracking();
      _localDataSource.positionStream.listen(
        (position) async {
          await _updateInfo(position: position);
        },
        onError: (e) {
          GetIt.I<LogMessageUseCase>().error(
            'Stream error',
            error: e,
            tag: 'LocationDebugRepo',
          );
          _updateInfo(errorMessage: e.toString());
        },
      );
      await refresh();
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> refresh() async {
    try {
      final position = await _localDataSource.getCurrentPosition();
      if (position != null) {
        await _updateInfo(position: position);
      }
      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> sendPosition(UserPosition position) async {
    try {
      _updateInfo(isSending: true);
      await _remoteDataSource.sendPosition(position);
      _updateInfo(isSending: false, lastSuccessMessage: 'Posizione inviata');
      return const Right(null);
    } catch (e) {
      _updateInfo(isSending: false, errorMessage: e.toString());
      return Left(GeneralFailure(e.toString()));
    }
  }

  @override
  Future<void> dispose() async {
    await _localDataSource.stopTracking();
    await _controller.close();
  }

  Future<void> _updateInfo({
    UserPosition? position,
    bool? isSending,
    String? lastSuccessMessage,
    String? errorMessage,
  }) async {
    String? address;
    Map<String, dynamic>? stats;
    final state = await _localDataSource.getLocationState();
    final workerPositions = await _localDataSource.getWorkerPositions();

    if (position != null) {
      address = await _localDataSource.getAddressFromCoordinates(
        position.latitude,
        position.longitude,
      );
      stats = {
        'service': state.service.name,
        'permission': state.permission.name,
        'accuracy': state.accuracy.name,
        'isUsable': state.isUsable,
        'lastFixAt': position.timestamp.toString(),
        'lat': position.latitude,
        'lng': position.longitude,
        'mocked': position.isMocked,
      };
    }

    _currentInfo = _currentInfo.copyWith(
      position: position,
      state: state,
      address: address,
      stats: stats,
      isSending: isSending,
      lastSuccessMessage: lastSuccessMessage,
      errorMessage: errorMessage,
      clearSuccessMessage: lastSuccessMessage == null,
      clearErrorMessage: errorMessage == null,
      workerPositions: workerPositions,
    );
    _controller.add(_currentInfo);
  }
}

