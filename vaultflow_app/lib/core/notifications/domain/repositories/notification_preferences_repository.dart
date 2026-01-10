import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_preferences.dart';

abstract class NotificationPreferencesRepository {
  Future<Either<Failure, NotificationPreferences>> getPreferences();
  Future<Either<Failure, void>> savePreferences(
      NotificationPreferences preferences);
}

