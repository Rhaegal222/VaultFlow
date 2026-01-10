// lib/features/debug/presentation/debug_ui/cubit/ui_inputs_state.dart

import 'package:equatable/equatable.dart';

class UiInputsState extends Equatable {
  final String textValue;
  final String passwordValue;
  final String? selectedFile;

  const UiInputsState({
    this.textValue = '',
    this.passwordValue = '',
    this.selectedFile,
  });

  UiInputsState copyWith({
    String? textValue,
    String? passwordValue,
    String? selectedFile,
  }) {
    return UiInputsState(
      textValue: textValue ?? this.textValue,
      passwordValue: passwordValue ?? this.passwordValue,
      selectedFile: selectedFile,
    );
  }

  @override
  List<Object?> get props => [textValue, passwordValue, selectedFile];
}
