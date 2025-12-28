import 'package:equatable/equatable.dart';

class DebugUiDisplayState extends Equatable {
  final String selectedFilter;
  final String selectedTimeRange;
  final String selectedSort;
  final String selectedStatus;

  const DebugUiDisplayState({
    this.selectedFilter = 'tutti',
    this.selectedTimeRange = '7gg',
    this.selectedSort = 'newest',
    this.selectedStatus = 'all',
  });

  DebugUiDisplayState copyWith({
    String? selectedFilter,
    String? selectedTimeRange,
    String? selectedSort,
    String? selectedStatus,
  }) {
    return DebugUiDisplayState(
      selectedFilter: selectedFilter ?? this.selectedFilter,
      selectedTimeRange: selectedTimeRange ?? this.selectedTimeRange,
      selectedSort: selectedSort ?? this.selectedSort,
      selectedStatus: selectedStatus ?? this.selectedStatus,
    );
  }

  @override
  List<Object?> get props => [
        selectedFilter,
        selectedTimeRange,
        selectedSort,
        selectedStatus,
      ];
}
