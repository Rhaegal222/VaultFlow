import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/core/location/domain/entities/location_params.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';

class GetCurrentPositionUseCase
    implements UseCase<UserPosition, LocationParams?> {
  final LocationRepository repository;

  GetCurrentPositionUseCase(this.repository);

  @override
  // Params è nullable per usare i default definiti nel datasource
  Future<Either<Failure, UserPosition>> call(LocationParams? params) async {
    return await repository.getCurrentPosition(params: params);
  }
}

