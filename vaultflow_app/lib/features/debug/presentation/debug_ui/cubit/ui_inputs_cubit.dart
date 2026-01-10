// lib/features/debug/presentation/debug_ui/cubit/ui_inputs_cubit.dart

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_inputs_state.dart';

class UiInputsCubit extends Cubit<UiInputsState> {
  UiInputsCubit() : super(const UiInputsState());

  void setTextValue(String value) {
    emit(state.copyWith(textValue: value));
  }

  void setPasswordValue(String value) {
    emit(state.copyWith(passwordValue: value));
  }

  void selectFile(String? filePath) {
    emit(state.copyWith(selectedFile: filePath));
  }

  void clearInputs() {
    emit(const UiInputsState());
  }
}

