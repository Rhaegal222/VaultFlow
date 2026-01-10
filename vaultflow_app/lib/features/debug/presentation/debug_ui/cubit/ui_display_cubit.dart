// lib/features/debug/presentation/debug_ui/cubit/ui_display_cubit.dart

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_display_state.dart';

class UiDisplayCubit extends Cubit<UiDisplayState> {
  UiDisplayCubit() : super(const UiDisplayState());

  void toggleFilter(String filter) {
    final newFilters = Set<String>.from(state.selectedFilters);
    if (newFilters.contains(filter)) {
      newFilters.remove(filter);
    } else {
      newFilters.add(filter);
    }
    emit(state.copyWith(selectedFilters: newFilters));
  }

  void setSearchQuery(String query) {
    emit(state.copyWith(searchQuery: query));
  }

  void clearFilters() {
    emit(const UiDisplayState());
  }
}

