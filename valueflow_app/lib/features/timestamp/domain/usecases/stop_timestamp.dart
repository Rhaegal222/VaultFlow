import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/location/domain/entities/user_position.dart';
import 'package:kmsmobile/core/usecases/usecase.dart';
import 'package:kmsmobile/features/timestamp/domain/entities/timestamp_state.dart';
import 'package:kmsmobile/features/timestamp/domain/repositories/timestamp_repository.dart';

class StopTimestampParams extends Equatable {
  final UserPosition position;
  final String? justification;
  final bool forceOffline;

  const StopTimestampParams({
    required this.position,
    this.justification,
    this.forceOffline = false,
  });

  @override
  List<Object?> get props => [position, justification, forceOffline];
}

class StopTimestamp implements UseCase<TimestampState, StopTimestampParams> {
  final TimestampRepository repository;

  StopTimestamp(this.repository);

  @override
  Future<Either<Failure, TimestampState>> call(
      StopTimestampParams params) async {
    return await repository.stopTimestamp(
      position: params.position,
      justification: params.justification,
      forceOffline: params.forceOffline,
    );
  }
}
