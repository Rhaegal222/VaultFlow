import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/file_control.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_layout_actions_state.dart';

class DebugUiLayoutActionsCubit extends Cubit<DebugUiLayoutActionsState> {
  DebugUiLayoutActionsCubit() : super(const DebugUiLayoutActionsState());

  void startLoading() {
    emit(state.copyWith(isLoading: true));
    Future.delayed(const Duration(seconds: 2), () {
      if (!isClosed) {
        emit(state.copyWith(isLoading: false));
      }
    });
  }

  void toggleExpanded() {
    emit(state.copyWith(isExpanded: !state.isExpanded));
  }

  void toggleExpanded2() {
    emit(state.copyWith(isExpanded2: !state.isExpanded2));
  }

  void toggleExpanded3() {
    emit(state.copyWith(isExpanded3: !state.isExpanded3));
  }

  void toggleExpanded4() {
    emit(state.copyWith(isExpanded4: !state.isExpanded4));
  }

  void toggleSwipe() {
    emit(state.copyWith(swipeSelected: !state.swipeSelected));
  }

  void updateFiles(List<FileAttachment> files) {
    emit(state.copyWith(files: files));
  }
}

