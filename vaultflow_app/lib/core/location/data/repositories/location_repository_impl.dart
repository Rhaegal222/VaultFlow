import 'dart:async';
import 'package:dartz/dartz.dart';
import 'package:geolocator/geolocator.dart'; // Solo per enum LocationPermission
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/data/datasources/location_datasource.dart';
import 'package:vaultflow_app/core/location/domain/entities/location_params.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';

class LocationRepositoryImpl implements LocationRepository {
  final LocationDataSource dataSource;

  LocationRepositoryImpl({required this.dataSource});

  @override
  Future<Either<Failure, UserPosition>> getCurrentPosition({
    LocationParams? params,
  }) async {
    try {
      // 1. Check Servizio (GPS attivo?)
      final serviceEnabled = await dataSource.isLocationEnabled();
      if (!serviceEnabled) {
        return const Left(
          LocationServiceDisabledFailure(
              message: 'Servizio di localizzazione disabilitato'),
        );
      }

      // 2. Check Permessi
      var permission = await dataSource.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await dataSource.requestPermission();
        if (permission == LocationPermission.denied) {
          return const Left(
            LocationPermissionFailure(
                message: 'Permesso di localizzazione negato dall\'utente'),
          );
        }
      }

      if (permission == LocationPermission.deniedForever) {
        return const Left(
          LocationPermissionFailure(
            message:
                'Permesso negato permanentemente. Abilitalo dalle impostazioni.',
          ),
        );
      }

      // 3. Ottieni Posizione (con gestione Timeout implicita nel datasource o qui)
      final position = await dataSource.getCurrentPosition(params: params);
      return Right(position);
    } on TimeoutException {
      return const Left(LocationTimeoutFailure());
    } on CacheException catch (e) {
      // Errori noti dal datasource (es. geolocator exception wrappata)
      return Left(CacheFailure(e.message));
    } catch (e) {
      // Errori imprevisti
      return Left(CacheFailure(e.toString()));
    }
  }

  @override
  Stream<Either<Failure, UserPosition>> listenLocationUpdates({
    LocationParams? params,
  }) {
    return dataSource
        .listenLocationUpdates(params: params)
        .map<Either<Failure, UserPosition>>((pos) => Right(pos))
        .handleError((error) {
      // Gestione errori nello stream (es. perdita segnale)
      return Left(CacheFailure(error.toString()));
    });
  }

  @override
  Future<Either<Failure, bool>> checkPermission() async {
    try {
      final p = await dataSource.checkPermission();
      // Consideriamo "validi" sia Always che WhileInUse
      return Right(
        p == LocationPermission.always || p == LocationPermission.whileInUse,
      );
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, bool>> requestPermission() async {
    try {
      final p = await dataSource.requestPermission();
      return Right(
        p == LocationPermission.always || p == LocationPermission.whileInUse,
      );
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, bool>> isLocationEnabled() async {
    try {
      return Right(await dataSource.isLocationEnabled());
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, bool>> openSettings() async {
    try {
      return Right(await dataSource.openAppSettings());
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }
}

