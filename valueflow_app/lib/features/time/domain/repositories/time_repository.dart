import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/features/time/data/models/time_models.dart';

abstract class TimeRepository {
  Future<Either<Failure, TimeState>> getTimeState();
  Future<Either<Failure, TimeDetailed>> getTimeDetailed();
  Future<Either<Failure, TimeCompareResult>> compareTime(DateTime clientTime);
  Future<Either<Failure, TimeHealth>> getHealth();

  // Mock Time Support
  DateTime get now;
  Duration get offset;
  Future<void> setTimeOffset(Duration offset);
}
