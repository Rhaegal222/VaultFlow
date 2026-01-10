import 'package:equatable/equatable.dart';

class DebugUiSelectionState extends Equatable {
  final bool toggleValue;
  final String? selectedValue;

  const DebugUiSelectionState({
    this.toggleValue = true,
    this.selectedValue = 'Opzione 2',
  });

  DebugUiSelectionState copyWith({
    bool? toggleValue,
    String? selectedValue,
    bool clearSelectedValue = false,
  }) {
    return DebugUiSelectionState(
      toggleValue: toggleValue ?? this.toggleValue,
      selectedValue:
          clearSelectedValue ? null : (selectedValue ?? this.selectedValue),
    );
  }

  @override
  List<Object?> get props => [toggleValue, selectedValue];
}
