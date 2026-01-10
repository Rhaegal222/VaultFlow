import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_display_state.dart';

class DebugUiDisplayCubit extends Cubit<DebugUiDisplayState> {
  DebugUiDisplayCubit() : super(const DebugUiDisplayState());

  void setFilter(String filter) {
    emit(state.copyWith(selectedFilter: filter));
  }

  void setTimeRange(String range) {
    emit(state.copyWith(selectedTimeRange: range));
  }

  void setSort(String sort) {
    emit(state.copyWith(selectedSort: sort));
  }

  void setStatus(String status) {
    emit(state.copyWith(selectedStatus: status));
  }
}

