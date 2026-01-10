import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';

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

