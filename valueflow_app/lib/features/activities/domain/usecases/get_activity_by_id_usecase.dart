import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/core/usecases/usecase.dart';
import 'package:vaultflow/features/activities/domain/entities/activity.dart';
import 'package:vaultflow/features/activities/domain/repositories/activities_repository.dart';

class GetActivityByIdUseCase implements UseCase<Activity, int> {
  final ActivitiesRepository repository;

  GetActivityByIdUseCase(this.repository);

  @override
  Future<Either<Failure, Activity>> call(int params) async {
    return await repository.getActivityById(params);
  }
}
