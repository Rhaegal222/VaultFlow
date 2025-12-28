// lib/features/debug/presentation/debug_ui/cubit/ui_display_state.dart

import 'package:equatable/equatable.dart';

class UiDisplayState extends Equatable {
  final Set<String> selectedFilters;
  final String searchQuery;

  const UiDisplayState({
    this.selectedFilters = const {},
    this.searchQuery = '',
  });

  UiDisplayState copyWith({
    Set<String>? selectedFilters,
    String? searchQuery,
  }) {
    return UiDisplayState(
      selectedFilters: selectedFilters ?? this.selectedFilters,
      searchQuery: searchQuery ?? this.searchQuery,
    );
  }

  @override
  List<Object?> get props => [selectedFilters, searchQuery];
}
