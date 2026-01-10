// FILE: lib/features/activities/presentation/cubit/activities_filter/activities_filter_state.dart
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_filter.dart';

class ActivitiesFilterState extends Equatable {
  final ActivitiesFilter filter;
  final bool hasActiveFilters;

  const ActivitiesFilterState({
    required this.filter,
    required this.hasActiveFilters,
  });

  factory ActivitiesFilterState.initial() {
    return const ActivitiesFilterState(
      filter: ActivitiesFilter.empty,
      hasActiveFilters: false,
    );
  }

  ActivitiesFilterState copyWith({
    ActivitiesFilter? filter,
    bool? hasActiveFilters,
  }) {
    return ActivitiesFilterState(
      filter: filter ?? this.filter,
      hasActiveFilters: hasActiveFilters ?? this.hasActiveFilters,
    );
  }

  @override
  List<Object?> get props => [filter, hasActiveFilters];
}

