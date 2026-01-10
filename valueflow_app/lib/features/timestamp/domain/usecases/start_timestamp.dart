import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/location/domain/entities/user_position.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/timestamp/domain/entities/timestamp_state.dart';
import 'package:kmsmobile/features/timestamp/domain/repositories/timestamp_repository.dart';

class StartTimestampParams extends Equatable {
  final UserPosition position;
  final bool forceOffline;

  const StartTimestampParams({
    required this.position,
    this.forceOffline = false,
  });

  @override
  List<Object?> get props => [position, forceOffline];
}

class StartTimestamp implements UseCase<TimestampState, StartTimestampParams> {
  final TimestampRepository repository;

  StartTimestamp(this.repository);

  @override
  Future<Either<Failure, TimestampState>> call(
      StartTimestampParams params) async {
    return await repository.startTimestamp(
      position: params.position,
      forceOffline: params.forceOffline,
    );
  }
}
