import 'dart:async';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_loaders_state.dart';

class DebugUiLoadersCubit extends Cubit<DebugUiLoadersState> {
  Timer? _timer;

  DebugUiLoadersCubit() : super(const DebugUiLoadersState()) {
    _startSimulation();
  }

  void _startSimulation() {
    _timer = Timer.periodic(const Duration(milliseconds: 1500), (timer) {
      if (isClosed) {
        timer.cancel();
        return;
      }

      final newLinear = (state.linearProgress + 0.15) % 1.0;
      final newCircular = (state.circularProgress + 0.10) % 1.0;

      emit(state.copyWith(
        linearProgress: newLinear,
        circularProgress: newCircular,
      ));
    });
  }

  @override
  Future<void> close() {
    _timer?.cancel();
    return super.close();
  }
}

