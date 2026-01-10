import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';

class CancelAllShiftRemindersUseCase implements UseCase<void, NoParams> {
  final NotificationPort notificationPort;

  CancelAllShiftRemindersUseCase(this.notificationPort);

  @override
  Future<Either<Failure, void>> call(NoParams params) async {
    return await notificationPort.cancelAllShiftReminders();
  }
}

