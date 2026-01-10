import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/network/connectivity/connectivity_adapter.dart';
import 'package:vaultflow_app/features/time/data/datasources/time_remote_datasource.dart';
import 'package:vaultflow_app/features/time/domain/repositories/time_repository.dart';
import 'package:vaultflow_app/features/time/data/models/time_models.dart';

import 'package:shared_preferences/shared_preferences.dart';

class TimeRepositoryImpl implements TimeRepository {
  final TimeRemoteDataSource remoteDataSource;
  final ConnectivityAdapter connectivity;
  final SharedPreferences prefs;

  Duration _offset = Duration.zero;

  static const String _prefKeyOffset = 'time_mock_offset_seconds';

  TimeRepositoryImpl({
    required this.remoteDataSource,
    required this.connectivity,
    required this.prefs,
  }) {
    _init();
  }

  void _init() {
    final seconds = prefs.getInt(_prefKeyOffset) ?? 0;
    _offset = Duration(seconds: seconds);
  }

  @override
  DateTime get now => DateTime.now().add(_offset);

  @override
  Duration get offset => _offset;

  @override
  Future<void> setTimeOffset(Duration offset) async {
    _offset = offset;
    await prefs.setInt(_prefKeyOffset, offset.inSeconds);
  }

  @override
  Future<Either<Failure, TimeState>> getTimeState() async {
    try {
      if (!await connectivity.hasConnectivity()) {
        return const Left(NetworkFailure('Offline mode'));
      }
      final result = await remoteDataSource.fetchTimeState();
      return Right(result);
    } on NetworkException catch (e) {
      return Left(NetworkFailure(e.message));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, TimeDetailed>> getTimeDetailed() async {
    try {
      if (!await connectivity.hasConnectivity()) {
        return const Left(NetworkFailure('Offline mode'));
      }
      final result = await remoteDataSource.fetchTimeDetailed();
      return Right(result);
    } on NetworkException catch (e) {
      return Left(NetworkFailure(e.message));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, TimeCompareResult>> compareTime(
      DateTime clientTime) async {
    try {
      if (!await connectivity.hasConnectivity()) {
        return const Left(NetworkFailure('Offline mode'));
      }
      final result = await remoteDataSource.compareTime(clientTime);
      return Right(result);
    } on NetworkException catch (e) {
      return Left(NetworkFailure(e.message));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, TimeHealth>> getHealth() async {
    try {
      if (!await connectivity.hasConnectivity()) {
        return const Left(NetworkFailure('Offline mode'));
      }
      final result = await remoteDataSource.fetchHealth();
      return Right(result);
    } on NetworkException catch (e) {
      return Left(NetworkFailure(e.message));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }
}

