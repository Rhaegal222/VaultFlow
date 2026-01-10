import 'package:equatable/equatable.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_sort.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_status_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/get_my_permissions_usecase.dart';

part 'my_permissions_state.dart';

class MyPermissionsCubit extends Cubit<MyPermissionsState> {
  final GetMyPermissionsUseCase getMyPermissionsUseCase;

  MyPermissionsCubit({required this.getMyPermissionsUseCase})
      : super(const MyPermissionsState());

  Future<void> loadPermissions() async {
    emit(state.copyWith(isLoading: true, nextCursor: null));

    final result = await getMyPermissionsUseCase(
      status: _mapStatus(state.filterStatus),
      from: state.filterFrom?.toIso8601String(),
      to: state.filterTo?.toIso8601String(),
      showPast: state.filterShowPast,
      search: state.filterSearch,
      sort: _mapSort(state.filterSort),
    );

    result.fold(
      (failure) => emit(state.copyWith(
        isLoading: false,
        errorMessage: failure is ServerFailure
            ? failure.message
            : 'Error loading permissions',
      )),
      (paginatedResult) => emit(state.copyWith(
        isLoading: false,
        permissions: paginatedResult.items, // Use items instead of data
        nextCursor: paginatedResult.nextCursor,
        errorMessage: null,
      )),
    );
  }

  Future<void> loadMorePermissions() async {
    if (state.isLoadingMore || state.nextCursor == null) return;

    emit(state.copyWith(isLoadingMore: true));

    final result = await getMyPermissionsUseCase(
      cursor: state.nextCursor,
      status: _mapStatus(state.filterStatus),
      from: state.filterFrom?.toIso8601String(),
      to: state.filterTo?.toIso8601String(),
      showPast: state.filterShowPast,
      search: state.filterSearch,
      sort: _mapSort(state.filterSort),
    );

    result.fold(
      (failure) => emit(state.copyWith(
        isLoadingMore: false,
        errorMessage: failure is ServerFailure
            ? failure.message
            : 'Error loading more permissions',
      )),
      (paginatedResult) => emit(state.copyWith(
        isLoadingMore: false,
        permissions: [...state.permissions, ...paginatedResult.items],
        nextCursor: paginatedResult.nextCursor,
      )),
    );
  }

  // Filter methods
  void setFilterStatus(PermissionStatus? status) {
    emit(state.copyWith(filterStatus: status));
    loadPermissions();
  }

  void setFilterDateFrom(DateTime? date) {
    emit(state.copyWith(filterFrom: date));
    loadPermissions();
  }

  void setFilterDateTo(DateTime? date) {
    emit(state.copyWith(filterTo: date));
    loadPermissions();
  }

  void setFilterShowPast(bool show) {
    emit(state.copyWith(filterShowPast: show));
    loadPermissions();
  }

  void setFilterSort(PermissionSort sort) {
    emit(state.copyWith(filterSort: sort));
    loadPermissions();
  }

  void setFilterSearch(String search) {
    emit(state.copyWith(filterSearch: search));
    loadPermissions();
  }

  void clearFilters() {
    emit(state.copyWith(
      filterStatus: null,
      filterFrom: null,
      filterTo: null,
      filterShowPast: false,
      filterSearch: null,
      filterSort: PermissionSort.newest,
    ));
    loadPermissions();
  }

  String? _mapSort(PermissionSort sort) {
    switch (sort) {
      case PermissionSort.newest:
        return 'date_desc';
      case PermissionSort.oldest:
        return 'date_asc';
    }
  }

  String? _mapStatus(PermissionStatus? status) {
    if (status == null) return null;
    switch (status) {
      case PermissionStatus.pending:
        return 'pendente';
      case PermissionStatus.approved:
        return 'approvato';
      case PermissionStatus.rejected:
        return 'negato';
    }
  }
}

