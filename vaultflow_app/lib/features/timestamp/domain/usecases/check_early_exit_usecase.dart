import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/auth/data/models/work_schedule_model.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/get_timestamp_state.dart';

class CheckEarlyExitUseCase
    implements UseCase<DateTime?, CheckEarlyExitParams> {
  final GetTimestampState getTimestampState;

  CheckEarlyExitUseCase(this.getTimestampState);

  @override
  Future<Either<Failure, DateTime?>> call(CheckEarlyExitParams params) async {
    final now = DateTime.now();
    final schedule = params.schedule;

    if (schedule.isEmpty) return const Right(null);

    // 1. Check if current time is within a work slot (Early Exit Check)
    bool isEarlyExit = false;
    DateTime? scheduledEnd;

    for (final slot in schedule) {
      final start = _toDateTimeAt(slot.start, now);
      final end = _toDateTimeAt(slot.end, now);

      if (now.isAfter(start) && now.isBefore(end)) {
        isEarlyExit = true;
        scheduledEnd = end;
        break;
      }
    }

    if (!isEarlyExit || scheduledEnd == null) {
      return const Right(null);
    }

    // 2. If early exit, check for active permission in current state
    final stateResult =
        await getTimestampState(const GetTimestampStateParams());

    return stateResult.fold(
      (failure) {
        // If check fails (e.g. network error), we assume NO permission and show warning
        // to be safe. Or we could suppress warning.
        // User requested: "non mostrare il popup se risponde 200".
        // If it fails (not 200), we show popup.
        return Right(scheduledEnd);
      },
      (state) {
        if (state.dailyUpdate?.permission != null) {
          // Active permission exists -> Suppress warning
          return const Right(null);
        } else {
          // No active permission -> Show warning
          return Right(scheduledEnd);
        }
      },
    );
  }

  DateTime _toDateTimeAt(String time, DateTime ref) {
    final parts = time.split(':').map(int.parse).toList();
    return DateTime(
      ref.year,
      ref.month,
      ref.day,
      parts[0],
      parts[1],
      parts.length > 2 ? parts[2] : 0,
    );
  }
}

class CheckEarlyExitParams {
  final List<WorkScheduleModel> schedule;

  const CheckEarlyExitParams({required this.schedule});
}

