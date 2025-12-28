// lib/features/debug/presentation/debug_ui/cubit/ui_selection_state.dart

import 'package:equatable/equatable.dart';

class UiSelectionState extends Equatable {
  final bool toggleValue;
  final String selectedValue;

  const UiSelectionState({
    this.toggleValue = false,
    this.selectedValue = 'Option 1',
  });

  UiSelectionState copyWith({
    bool? toggleValue,
    String? selectedValue,
  }) {
    return UiSelectionState(
      toggleValue: toggleValue ?? this.toggleValue,
      selectedValue: selectedValue ?? this.selectedValue,
    );
  }

  @override
  List<Object?> get props => [toggleValue, selectedValue];
}
