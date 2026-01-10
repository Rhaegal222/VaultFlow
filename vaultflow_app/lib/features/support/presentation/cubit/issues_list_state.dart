import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';

/// Unified state for Issues List (following EmployeePermissionsState pattern)
class IssuesListState extends Equatable {
  final List<Issue> issues;
  final bool isLoading;
  final bool isLoadingMore;
  final String? errorMessage;

  // Filters
  final IssueStatus? filterStatus;
  final IssueCategory? filterCategory;
  final String? filterSearch;
  final String? filterSort;
  final String? filterScope;

  // Pagination
  final String? nextCursor;
  final bool hasMore;

  const IssuesListState({
    this.issues = const [],
    this.isLoading = false,
    this.isLoadingMore = false,
    this.errorMessage,
    this.filterStatus,
    this.filterCategory,
    this.filterSearch,
    this.filterSort = 'newest',
    this.filterScope,
    this.nextCursor,
    this.hasMore = true,
  });

  @override
  List<Object?> get props => [
        issues,
        isLoading,
        isLoadingMore,
        errorMessage,
        filterStatus,
        filterCategory,
        filterSearch,
        filterSort,
        filterScope,
        nextCursor,
        hasMore,
      ];

  IssuesListState copyWith({
    List<Issue>? issues,
    bool? isLoading,
    bool? isLoadingMore,
    String? errorMessage,
    bool clearError = false,
    IssueStatus? filterStatus,
    bool clearFilterStatus = false,
    IssueCategory? filterCategory,
    bool clearFilterCategory = false,
    String? filterSearch,
    bool clearFilterSearch = false,
    String? filterSort,
    String? filterScope,
    String? nextCursor,
    bool clearNextCursor = false,
    bool? hasMore,
  }) {
    return IssuesListState(
      issues: issues ?? this.issues,
      isLoading: isLoading ?? this.isLoading,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      errorMessage: clearError ? null : (errorMessage ?? this.errorMessage),
      filterStatus:
          clearFilterStatus ? null : (filterStatus ?? this.filterStatus),
      filterCategory:
          clearFilterCategory ? null : (filterCategory ?? this.filterCategory),
      filterSearch:
          clearFilterSearch ? null : (filterSearch ?? this.filterSearch),
      filterSort: filterSort ?? this.filterSort,
      filterScope: filterScope ?? this.filterScope,
      nextCursor: clearNextCursor ? null : (nextCursor ?? this.nextCursor),
      hasMore: hasMore ?? this.hasMore,
    );
  }
}

