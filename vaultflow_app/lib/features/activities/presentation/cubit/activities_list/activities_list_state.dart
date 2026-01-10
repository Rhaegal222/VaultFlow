// FILE: lib/features/activities/presentation/cubit/activities_list/activities_list_state.dart
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_entity.dart';

abstract class ActivitiesListState extends Equatable {
  const ActivitiesListState();

  @override
  List<Object?> get props => [];
}

class ActivitiesListInitial extends ActivitiesListState {
  const ActivitiesListInitial();
}

class ActivitiesListLoading extends ActivitiesListState {
  const ActivitiesListLoading();
}

class ActivitiesListLoaded extends ActivitiesListState {
  final List<ActivityEntity> items;
  final int currentPage;
  final bool hasMore;
  final bool isLoadingMore;

  const ActivitiesListLoaded({
    required this.items,
    required this.currentPage,
    required this.hasMore,
    this.isLoadingMore = false,
  });

  ActivitiesListLoaded copyWith({
    List<ActivityEntity>? items,
    int? currentPage,
    bool? hasMore,
    bool? isLoadingMore,
  }) {
    return ActivitiesListLoaded(
      items: items ?? this.items,
      currentPage: currentPage ?? this.currentPage,
      hasMore: hasMore ?? this.hasMore,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
    );
  }

  @override
  List<Object?> get props => [items, currentPage, hasMore, isLoadingMore];
}

class ActivitiesListFailure extends ActivitiesListState {
  final String message;

  const ActivitiesListFailure(this.message);

  @override
  List<Object?> get props => [message];
}

