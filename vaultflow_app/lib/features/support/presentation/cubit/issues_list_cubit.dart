import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';
import 'package:vaultflow_app/features/support/domain/repositories/support_repository.dart';
import 'package:vaultflow_app/features/support/presentation/cubit/issues_list_state.dart';

/// Cubit for managing issues list (developers only)
class IssuesListCubit extends Cubit<IssuesListState> {
  final SupportRepository _repository;

  IssuesListCubit({required SupportRepository repository})
      : _repository = repository,
        super(const IssuesListState());

  Future<void> loadIssues() async {
    if (isClosed) return;
    emit(state.copyWith(
        isLoading: true, clearError: true, clearNextCursor: true));

    final result = await _repository.getIssues(
      status: state.filterStatus?.value,
      category: state.filterCategory?.value,
      search: state.filterSearch,
      sort: _mapSort(state.filterSort),
      scope: state.filterScope,
    );

    if (isClosed) return;
    result.fold(
      (failure) => emit(state.copyWith(
        isLoading: false,
        errorMessage: failure is ServerFailure
            ? failure.message
            : 'Errore durante il caricamento',
      )),
      (paginatedResult) => emit(state.copyWith(
        isLoading: false,
        issues: paginatedResult.items,
        nextCursor: paginatedResult.nextCursor,
        hasMore: paginatedResult.nextCursor != null,
      )),
    );
  }

  Future<void> loadMoreIssues() async {
    if (isClosed || state.isLoadingMore || state.nextCursor == null) return;
    emit(state.copyWith(isLoadingMore: true));

    final result = await _repository.getIssues(
      status: state.filterStatus?.value,
      category: state.filterCategory?.value,
      search: state.filterSearch,
      sort: _mapSort(state.filterSort),
      scope: state.filterScope,
      cursor: state.nextCursor,
    );

    if (isClosed) return;
    result.fold(
      (failure) => emit(state.copyWith(
        isLoadingMore: false,
        errorMessage: failure is ServerFailure
            ? failure.message
            : 'Errore durante il caricamento',
      )),
      (paginatedResult) => emit(state.copyWith(
        isLoadingMore: false,
        issues: [...state.issues, ...paginatedResult.items],
        nextCursor: paginatedResult.nextCursor,
        hasMore: paginatedResult.nextCursor != null,
      )),
    );
  }

  Future<void> refresh() async {
    await loadIssues();
  }

  void setScope(String scope) {
    emit(state.copyWith(filterScope: scope));
    loadIssues();
  }

  // Filter methods
  void setFilterStatus(IssueStatus? status) {
    emit(state.copyWith(
      filterStatus: status,
      clearFilterStatus: status == null,
    ));
    loadIssues();
  }

  void setFilterCategory(IssueCategory? category) {
    emit(state.copyWith(
      filterCategory: category,
      clearFilterCategory: category == null,
    ));
    loadIssues();
  }

  void setFilterSearch(String? search) {
    emit(state.copyWith(
      filterSearch: search,
      clearFilterSearch: search == null || search.isEmpty,
    ));
    loadIssues();
  }

  void setFilterSort(String? sort) {
    emit(state.copyWith(filterSort: sort));
    loadIssues();
  }

  void clearFilters() {
    emit(state.copyWith(
      clearFilterStatus: true,
      clearFilterCategory: true,
      clearFilterSearch: true,
      filterSort: 'newest',
    ));
    loadIssues();
  }

  String? _mapSort(String? sort) {
    switch (sort) {
      case 'newest':
        return 'date_desc';
      case 'oldest':
        return 'date_asc';
      default:
        return 'date_desc';
    }
  }
}

