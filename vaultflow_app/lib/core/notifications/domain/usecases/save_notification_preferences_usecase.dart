import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_preferences.dart';
import 'package:vaultflow_app/core/notifications/domain/repositories/notification_preferences_repository.dart';

class SaveNotificationPreferencesUseCase
    implements UseCase<void, NotificationPreferences> {
  final NotificationPreferencesRepository _repository;

  SaveNotificationPreferencesUseCase(this._repository);

  @override
  Future<Either<Failure, void>> call(NotificationPreferences params) {
    return _repository.savePreferences(params);
  }
}

