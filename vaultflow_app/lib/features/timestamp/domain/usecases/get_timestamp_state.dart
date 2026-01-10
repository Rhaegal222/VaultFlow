import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';

class GetTimestampState
    extends UseCase<TimestampState, GetTimestampStateParams> {
  final TimestampRepository repository;

  GetTimestampState(this.repository);

  @override
  Future<Either<Failure, TimestampState>> call(
      GetTimestampStateParams params) async {
    return await repository.getState(
        forceOffline: params.forceOffline, forceRefresh: params.forceRefresh);
  }
}

class GetTimestampStateParams extends Equatable {
  final bool forceOffline;

  final bool forceRefresh;

  const GetTimestampStateParams(
      {this.forceOffline = false, this.forceRefresh = false});

  @override
  List<Object?> get props => [forceOffline, forceRefresh];
}

