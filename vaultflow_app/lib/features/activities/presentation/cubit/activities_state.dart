import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_filter.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';

abstract class ActivitiesState extends Equatable {
  const ActivitiesState();

  @override
  List<Object?> get props => [];
}

class ActivitiesInitial extends ActivitiesState {
  const ActivitiesInitial();
}

class ActivitiesLoading extends ActivitiesState {
  const ActivitiesLoading();
}

class ActivitiesLoaded extends ActivitiesState {
  final List<Activity> activities;
  final ActivitiesFilter filter;
  final int currentPage;
  final String? nextCursor;
  final bool hasMore;
  final bool isLoadingMore;

  const ActivitiesLoaded({
    required this.activities,
    this.filter = const ActivitiesFilter(),
    this.currentPage = 1,
    this.nextCursor,
    this.hasMore = true,
    this.isLoadingMore = false,
  });

  ActivitiesLoaded copyWith({
    List<Activity>? activities,
    ActivitiesFilter? filter,
    int? currentPage,
    String? nextCursor,
    bool? hasMore,
    bool? isLoadingMore,
  }) {
    return ActivitiesLoaded(
      activities: activities ?? this.activities,
      filter: filter ?? this.filter,
      currentPage: currentPage ?? this.currentPage,
      nextCursor: nextCursor ?? this.nextCursor,
      hasMore: hasMore ?? this.hasMore,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
    );
  }

  @override
  List<Object?> get props =>
      [activities, filter, currentPage, nextCursor, hasMore, isLoadingMore];
}

class ActivitiesError extends ActivitiesState {
  final String message;

  const ActivitiesError(this.message);

  @override
  List<Object?> get props => [message];
}

