// lib/features/debug/presentation/debug_ui/cubit/ui_layout_actions_state.dart

import 'package:equatable/equatable.dart';

class UiLayoutActionsState extends Equatable {
  final bool isLoading;
  final bool isExpanded;

  const UiLayoutActionsState({
    this.isLoading = false,
    this.isExpanded = false,
  });

  UiLayoutActionsState copyWith({
    bool? isLoading,
    bool? isExpanded,
  }) {
    return UiLayoutActionsState(
      isLoading: isLoading ?? this.isLoading,
      isExpanded: isExpanded ?? this.isExpanded,
    );
  }

  @override
  List<Object?> get props => [isLoading, isExpanded];
}
