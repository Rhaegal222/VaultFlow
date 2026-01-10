// lib/features/debug/presentation/debug_ui/cubit/ui_layout_actions_cubit.dart

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_layout_actions_state.dart';

class UiLayoutActionsCubit extends Cubit<UiLayoutActionsState> {
  UiLayoutActionsCubit() : super(const UiLayoutActionsState());

  void toggleLoading() {
    emit(state.copyWith(isLoading: !state.isLoading));
  }

  void toggleExpanded() {
    emit(state.copyWith(isExpanded: !state.isExpanded));
  }

  void setLoading(bool value) {
    emit(state.copyWith(isLoading: value));
  }

  void setExpanded(bool value) {
    emit(state.copyWith(isExpanded: value));
  }
}

