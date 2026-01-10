// lib/features/debug/presentation/debug_ui/cubit/ui_selection_cubit.dart

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_selection_state.dart';

class UiSelectionCubit extends Cubit<UiSelectionState> {
  UiSelectionCubit() : super(const UiSelectionState());

  void toggleValue(bool value) {
    emit(state.copyWith(toggleValue: value));
  }

  void selectValue(String value) {
    emit(state.copyWith(selectedValue: value));
  }
}

