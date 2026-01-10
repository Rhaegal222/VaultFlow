import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_selection_state.dart';

class DebugUiSelectionCubit extends Cubit<DebugUiSelectionState> {
  DebugUiSelectionCubit() : super(const DebugUiSelectionState());

  void togglePush(bool value) {
    emit(state.copyWith(toggleValue: value));
  }

  void selectCategory(String? value) {
    if (value == null) {
      emit(state.copyWith(clearSelectedValue: true));
    } else {
      emit(state.copyWith(selectedValue: value));
    }
  }
}

