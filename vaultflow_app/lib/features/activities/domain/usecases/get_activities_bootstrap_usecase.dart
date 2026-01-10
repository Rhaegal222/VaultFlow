// FILE: lib/features/activities/domain/usecases/get_activities_bootstrap_usecase.dart
import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_bootstrap_entity.dart';
import 'package:vaultflow_app/features/activities/domain/repositories/activities_repository.dart';

class GetActivitiesBootstrapUseCase
    implements UseCase<ActivitiesBootstrapEntity, NoParams> {
  final ActivitiesRepository repository;

  GetActivitiesBootstrapUseCase(this.repository);

  @override
  Future<Either<Failure, ActivitiesBootstrapEntity>> call(
      NoParams params) async {
    return await repository.getBootstrap();
  }
}

