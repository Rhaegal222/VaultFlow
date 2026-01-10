import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_filter.dart';
import 'package:vaultflow_app/features/activities/domain/usecases/get_activities_usecase.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_state.dart';

class ActivitiesCubit extends Cubit<ActivitiesState> {
  final GetActivitiesUseCase getActivitiesUseCase;

  ActivitiesCubit({required this.getActivitiesUseCase})
      : super(const ActivitiesInitial());

  ActivitiesFilter get currentFilter {
    if (state is ActivitiesLoaded) {
      return (state as ActivitiesLoaded).filter;
    }
    return const ActivitiesFilter();
  }

  Future<void> loadActivities({ActivitiesFilter? filter}) async {
    emit(const ActivitiesLoading());

    final currentFilter = filter ?? const ActivitiesFilter();

    final result = await getActivitiesUseCase(GetActivitiesParams(
      filter: currentFilter,
      cursor: null,
    ));

    result.fold(
      (failure) => emit(ActivitiesError(failure.message)),
      (paginatedResult) => emit(ActivitiesLoaded(
        activities: paginatedResult.items,
        filter: currentFilter,
        currentPage: 1,
        nextCursor: paginatedResult.nextCursor,
        hasMore: paginatedResult.nextCursor != null,
      )),
    );
  }

  Future<void> loadMoreActivities() async {
    if (state is! ActivitiesLoaded) return;
    final currentState = state as ActivitiesLoaded;
    if (currentState.isLoadingMore || !currentState.hasMore) return;

    emit(currentState.copyWith(isLoadingMore: true));

    final result = await getActivitiesUseCase(GetActivitiesParams(
      filter: currentState.filter,
      cursor: currentState.nextCursor,
    ));

    result.fold(
      (failure) => emit(currentState.copyWith(isLoadingMore: false)),
      (paginatedResult) => emit(currentState.copyWith(
        activities: [...currentState.activities, ...paginatedResult.items],
        currentPage: currentState.currentPage + 1,
        nextCursor: paginatedResult.nextCursor,
        hasMore: paginatedResult.nextCursor != null,
        isLoadingMore: false,
      )),
    );
  }

  Future<void> updateFilter(ActivitiesFilter newFilter) async {
    await loadActivities(filter: newFilter);
  }
}

