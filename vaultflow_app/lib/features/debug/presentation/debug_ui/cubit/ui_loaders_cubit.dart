// lib/features/debug/presentation/debug_ui/cubit/ui_loaders_cubit.dart

import 'dart:async';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_loaders_state.dart';

class UiLoadersCubit extends Cubit<UiLoadersState> {
  Timer? _timer;

  UiLoadersCubit() : super(const UiLoadersState());

  void startProgress() {
    emit(state.copyWith(isLoading: true, progress: 0.0));

    _timer?.cancel();
    _timer = Timer.periodic(const Duration(milliseconds: 100), (timer) {
      final newProgress = state.progress + 0.05;
      if (newProgress >= 1.0) {
        timer.cancel();
        emit(state.copyWith(progress: 1.0, isLoading: false));
      } else {
        emit(state.copyWith(progress: newProgress));
      }
    });
  }

  void resetProgress() {
    _timer?.cancel();
    emit(const UiLoadersState());
  }

  @override
  Future<void> close() {
    _timer?.cancel();
    return super.close();
  }
}

