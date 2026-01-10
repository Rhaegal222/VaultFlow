// lib/features/debug/presentation/debug_ui/cubit/ui_datetime_cubit.dart

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/ui_datetime_state.dart';

class UiDatetimeCubit extends Cubit<UiDatetimeState> {
  UiDatetimeCubit() : super(const UiDatetimeState());

  void selectDate(DateTime? date) {
    emit(state.copyWith(selectedDate: date));
  }

  void selectTime(TimeOfDay? time) {
    emit(state.copyWith(selectedTime: time));
  }

  void clearDateTime() {
    emit(const UiDatetimeState());
  }
}

