part of 'my_permissions_cubit.dart';

class MyPermissionsState extends Equatable {
  final List<Permission> permissions;
  final bool isLoading;
  final String? errorMessage;
  final String? nextCursor;
  final bool isLoadingMore;

  // Filter fields
  final PermissionStatus? filterStatus;
  final DateTime? filterFrom;
  final DateTime? filterTo;
  final bool filterShowPast;
  final String? filterSearch;
  final PermissionSort filterSort;

  const MyPermissionsState({
    this.permissions = const [],
    this.isLoading = false,
    this.errorMessage,
    this.nextCursor,
    this.isLoadingMore = false,
    this.filterStatus,
    this.filterFrom,
    this.filterTo,
    this.filterShowPast = false,
    this.filterSearch,
    this.filterSort = PermissionSort.newest,
  });

  MyPermissionsState copyWith({
    List<Permission>? permissions,
    bool? isLoading,
    String? errorMessage,
    String? nextCursor,
    bool? isLoadingMore,
    Object? filterStatus = _sentinel,
    Object? filterFrom = _sentinel,
    Object? filterTo = _sentinel,
    bool? filterShowPast,
    Object? filterSearch = _sentinel,
    PermissionSort? filterSort,
  }) {
    return MyPermissionsState(
      permissions: permissions ?? this.permissions,
      isLoading: isLoading ?? this.isLoading,
      errorMessage: errorMessage,
      nextCursor: nextCursor ?? this.nextCursor,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      filterStatus: filterStatus == _sentinel
          ? this.filterStatus
          : filterStatus as PermissionStatus?,
      filterFrom:
          filterFrom == _sentinel ? this.filterFrom : filterFrom as DateTime?,
      filterTo: filterTo == _sentinel ? this.filterTo : filterTo as DateTime?,
      filterShowPast: filterShowPast ?? this.filterShowPast,
      filterSearch: filterSearch == _sentinel
          ? this.filterSearch
          : filterSearch as String?,
      filterSort: filterSort ?? this.filterSort,
    );
  }

  @override
  List<Object?> get props => [
        permissions,
        isLoading,
        errorMessage,
        nextCursor,
        isLoadingMore,
        filterStatus,
        filterFrom,
        filterTo,
        filterShowPast,
        filterSearch,
        filterSort,
      ];
}

class MyPermissionsError extends MyPermissionsState {
  final String message;

  const MyPermissionsError(this.message);

  @override
  List<Object> get props => [message];
}

class _Sentinel {
  const _Sentinel();
}

const _sentinel = _Sentinel();
