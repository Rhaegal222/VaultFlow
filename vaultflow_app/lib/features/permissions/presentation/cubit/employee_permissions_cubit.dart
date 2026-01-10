import 'package:equatable/equatable.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_sort.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_status_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/get_employee_permissions_usecase.dart';

part 'employee_permissions_state.dart';

class EmployeePermissionsCubit extends Cubit<EmployeePermissionsState> {
  final GetEmployeePermissionsUseCase getEmployeePermissionsUseCase;

  EmployeePermissionsCubit({required this.getEmployeePermissionsUseCase})
      : super(const EmployeePermissionsState());

  Future<void> loadPermissions() async {
    if (isClosed) return;
    emit(state.copyWith(isLoading: true, nextCursor: null));

    final result = await getEmployeePermissionsUseCase(
      status: state.selectedView == EmployeePermissionsView.pending
          ? 'pendente'
          : _mapStatus(state.filterStatus),
      from: state.filterFrom?.toIso8601String(),
      to: state.filterTo?.toIso8601String(),
      showPast: state.filterShowPast,
      search: state.filterSearch,
      sort: _mapSort(state.filterSort),
      directCollaboratorsOnly: state.filterOnlyDirectCollaborators,
    );

    if (isClosed) return;
    result.fold(
      (failure) => emit(state.copyWith(
        isLoading: false,
        errorMessage: failure is ServerFailure
            ? failure.message
            : 'Error loading permissions',
      )),
      (paginatedResult) => emit(state.copyWith(
        isLoading: false,
        permissions: paginatedResult.items,
        nextCursor: paginatedResult.nextCursor,
        errorMessage: null,
      )),
    );
  }

  Future<void> loadMorePermissions() async {
    if (isClosed) return;
    if (state.isLoadingMore || state.nextCursor == null) return;

    emit(state.copyWith(isLoadingMore: true));

    final result = await getEmployeePermissionsUseCase(
      cursor: state.nextCursor,
      status: state.selectedView == EmployeePermissionsView.pending
          ? 'pendente'
          : _mapStatus(state.filterStatus),
      from: state.filterFrom?.toIso8601String(),
      to: state.filterTo?.toIso8601String(),
      showPast: state.filterShowPast,
      search: state.filterSearch,
      sort: _mapSort(state.filterSort),
      directCollaboratorsOnly: state.filterOnlyDirectCollaborators,
    );

    if (isClosed) return;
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

  void setFilterSearch(String search) {
    emit(state.copyWith(filterSearch: search));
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

  void setfilterOnlyDirectCollaborators(bool show) {
    emit(state.copyWith(filterOnlyDirectCollaborators: show));
    loadPermissions();
  }

  void setTabView(EmployeePermissionsView view) {
    DateTime? from = state.filterFrom;
    DateTime? to = state.filterTo;

    // Reset dates if switching to Pending or All
    if (view == EmployeePermissionsView.pending ||
        view == EmployeePermissionsView.all) {
      from = null;
      to = null;
    } else if (view == EmployeePermissionsView.daily && from == null) {
      // Default to today if switching to Daily and no date is set
      final now = DateTime.now();
      from = DateTime(now.year, now.month, now.day);
      to = DateTime(now.year, now.month, now.day, 23, 59, 59);
    }

    emit(state.copyWith(
      selectedView: view,
      filterStatus: null,
      filterFrom: from,
      filterTo: to,
      filterSearch: null,
      filterShowPast: view == EmployeePermissionsView.daily,
      filterSort: PermissionSort.newest,
      filterOnlyDirectCollaborators: view == EmployeePermissionsView.pending,
    ));
    loadPermissions();
  }

  void setFilterDate(DateTime date) {
    final startOfDay = DateTime(date.year, date.month, date.day);
    final endOfDay = DateTime(date.year, date.month, date.day, 23, 59, 59);
    emit(state.copyWith(
      filterFrom: startOfDay,
      filterTo: endOfDay,
    ));
    loadPermissions();
  }

  void clearFilters() {
    emit(state.copyWith(
      filterStatus: null,
      filterFrom: null,
      filterTo: null,
      filterSearch: null,
      filterShowPast: false,
      filterSort: PermissionSort.newest,
      filterOnlyDirectCollaborators: true,
      selectedView: EmployeePermissionsView.pending,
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

