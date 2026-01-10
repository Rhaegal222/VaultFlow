import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_bootstrap_entity.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';

abstract class ActivitiesRepository {
  Future<Either<Failure, PaginatedResult<Activity>>> getActivities({
    String? search,
    DateTime? from,
    DateTime? to,
    List<int>? responsabili,
    int? dipendente,
    List<int>? stati,
    List<int>? settori,
    List<int>? aziende,
    List<int>? aziendeEsterne,
    List<int>? tipos,
    List<int>? tipologias,
    bool? ignoreDate,
    String? sort,
    String? cursor,
  });

  Future<Either<Failure, ActivitiesBootstrapEntity>> getBootstrap();

  Future<Either<Failure, Activity>> getActivityById(int id);
}

