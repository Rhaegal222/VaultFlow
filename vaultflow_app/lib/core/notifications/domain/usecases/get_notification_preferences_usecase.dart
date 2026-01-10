import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_preferences.dart';
import 'package:vaultflow_app/core/notifications/domain/repositories/notification_preferences_repository.dart';

class GetNotificationPreferencesUseCase
    implements UseCase<NotificationPreferences, NoParams> {
  final NotificationPreferencesRepository _repository;

  GetNotificationPreferencesUseCase(this._repository);

  @override
  Future<Either<Failure, NotificationPreferences>> call(NoParams params) {
    return _repository.getPreferences();
  }
}

