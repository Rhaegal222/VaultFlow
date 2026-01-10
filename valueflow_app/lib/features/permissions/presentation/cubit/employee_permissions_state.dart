part of 'employee_permissions_cubit.dart';

enum EmployeePermissionsView { pending, daily, all }

class EmployeePermissionsState extends Equatable {
  final List<Permission> permissions;
  final bool isLoading;
  final bool isLoadingMore;
  final String? nextCursor;
  final String? errorMessage;

  // Filter fields
  final PermissionStatus? filterStatus;
  final DateTime? filterFrom;
  final DateTime? filterTo;
  final String? filterSearch;
  final bool filterShowPast;
  final PermissionSort filterSort;
  final bool filterOnlyDirectCollaborators;
  final EmployeePermissionsView selectedView;

  const EmployeePermissionsState({
    this.permissions = const [],
    this.isLoading = false,
    this.isLoadingMore = false,
    this.nextCursor,
    this.errorMessage,
    this.filterStatus,
    this.filterFrom,
    this.filterTo,
    this.filterSearch,
    this.filterShowPast = false,
    this.filterSort = PermissionSort.newest,
    this.filterOnlyDirectCollaborators = true,
    this.selectedView = EmployeePermissionsView.pending,
  });

  EmployeePermissionsState copyWith({
    List<Permission>? permissions,
    bool? isLoading,
    bool? isLoadingMore,
    String? nextCursor,
    String? errorMessage,
    Object? filterStatus = _sentinel,
    Object? filterFrom = _sentinel,
    Object? filterTo = _sentinel,
    Object? filterSearch = _sentinel,
    bool? filterShowPast,
    PermissionSort? filterSort,
    bool? filterOnlyDirectCollaborators,
    EmployeePermissionsView? selectedView,
  }) {
    return EmployeePermissionsState(
      permissions: permissions ?? this.permissions,
      isLoading: isLoading ?? this.isLoading,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      nextCursor: nextCursor ?? this.nextCursor,
      errorMessage: errorMessage,
      filterStatus: filterStatus == _sentinel
          ? this.filterStatus
          : filterStatus as PermissionStatus?,
      filterFrom:
          filterFrom == _sentinel ? this.filterFrom : filterFrom as DateTime?,
      filterTo: filterTo == _sentinel ? this.filterTo : filterTo as DateTime?,
      filterSearch: filterSearch == _sentinel
          ? this.filterSearch
          : filterSearch as String?,
      filterShowPast: filterShowPast ?? this.filterShowPast,
      filterSort: filterSort ?? this.filterSort,
      filterOnlyDirectCollaborators:
          filterOnlyDirectCollaborators ?? this.filterOnlyDirectCollaborators,
      selectedView: selectedView ?? this.selectedView,
    );
  }

  @override
  List<Object?> get props => [
        permissions,
        isLoading,
        isLoadingMore,
        nextCursor,
        errorMessage,
        filterStatus,
        filterFrom,
        filterTo,
        filterSearch,
        filterShowPast,
        filterSort,
        filterOnlyDirectCollaborators,
        selectedView,
      ];
}

class _Sentinel {
  const _Sentinel();
}

const _sentinel = _Sentinel();
