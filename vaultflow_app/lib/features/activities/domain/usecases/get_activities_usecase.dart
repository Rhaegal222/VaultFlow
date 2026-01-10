import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/enums/activity_sort.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_filter.dart';
import 'package:vaultflow_app/features/activities/domain/repositories/activities_repository.dart';
import 'package:vaultflow_app/common/models/paginated_result.dart';

class GetActivitiesUseCase
    implements UseCase<PaginatedResult<Activity>, GetActivitiesParams> {
  final ActivitiesRepository repository;

  GetActivitiesUseCase(this.repository);

  @override
  Future<Either<Failure, PaginatedResult<Activity>>> call(
      GetActivitiesParams params) async {
    return await repository.getActivities(
      search: params.filter.search,
      from: params.filter.from,
      to: params.filter.to,
      responsabili: params.filter.responsabiliIds,
      dipendente: params.filter.dipendenteId,
      stati: params.filter.statiIds,
      settori: params.filter.settoriIds,
      aziende: params.filter.aziendeIds,
      aziendeEsterne: params.filter.aziendeEsterneIds,
      tipos: params.filter.tipoIds,
      tipologias: params.filter.tipologiaIds,
      ignoreDate: params.filter.ignoreDate,
      sort: _mapSort(params.filter.sort),
      cursor: params.cursor,
    );
  }

  String? _mapSort(ActivitySort sort) {
    switch (sort) {
      case ActivitySort.newest:
        return 'date_desc';
      case ActivitySort.oldest:
        return 'date_asc';
    }
  }
}

class GetActivitiesParams extends Equatable {
  final ActivitiesFilter filter;
  final String? cursor;

  const GetActivitiesParams({
    required this.filter,
    this.cursor,
  });

  @override
  List<Object?> get props => [filter, cursor];
}

