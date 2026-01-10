import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/data/datasources/notification_preferences_local_datasource.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_preferences.dart';
import 'package:vaultflow_app/core/notifications/domain/repositories/notification_preferences_repository.dart';

class NotificationPreferencesRepositoryImpl
    implements NotificationPreferencesRepository {
  final NotificationPreferencesLocalDataSource _localDataSource;

  NotificationPreferencesRepositoryImpl({
    required NotificationPreferencesLocalDataSource localDataSource,
  }) : _localDataSource = localDataSource;

  @override
  Future<Either<Failure, NotificationPreferences>> getPreferences() async {
    try {
      final preferences = await _localDataSource.getPreferences();
      return Right(preferences);
    } on CacheException catch (e) {
      return Left(CacheFailure(e.message));
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> savePreferences(
      NotificationPreferences preferences) async {
    try {
      await _localDataSource.savePreferences(preferences);
      return const Right(null);
    } on CacheException catch (e) {
      return Left(CacheFailure(e.message));
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }
}

