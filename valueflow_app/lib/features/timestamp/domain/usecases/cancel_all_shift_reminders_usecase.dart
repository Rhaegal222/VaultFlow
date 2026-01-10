import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/notifications/ports/notification_port.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';

class CancelAllShiftRemindersUseCase implements UseCase<void, NoParams> {
  final NotificationPort notificationPort;

  CancelAllShiftRemindersUseCase(this.notificationPort);

  @override
  Future<Either<Failure, void>> call(NoParams params) async {
    return await notificationPort.cancelAllShiftReminders();
  }
}
