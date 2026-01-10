import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/core/notifications/domain/models/notification_preferences.dart';
import 'package:kmsmobile/core/notifications/domain/repositories/notification_preferences_repository.dart';

class GetNotificationPreferencesUseCase
    implements UseCase<NotificationPreferences, NoParams> {
  final NotificationPreferencesRepository _repository;

  GetNotificationPreferencesUseCase(this._repository);

  @override
  Future<Either<Failure, NotificationPreferences>> call(NoParams params) {
    return _repository.getPreferences();
  }
}
