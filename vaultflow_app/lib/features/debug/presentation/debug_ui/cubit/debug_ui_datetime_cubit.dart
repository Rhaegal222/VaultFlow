import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_datetime_state.dart';

class DebugUiDatetimeCubit extends Cubit<DebugUiDatetimeState> {
  DebugUiDatetimeCubit() : super(const DebugUiDatetimeState());

  void updateDate(DateTime? date) {
    if (date == null) {
      emit(state.copyWith(clearDate: true));
    } else {
      emit(state.copyWith(selectedDate: date));
    }
  }

  void updateTime(TimeOfDay? time) {
    if (time == null) {
      emit(state.copyWith(clearTime: true));
    } else {
      emit(state.copyWith(selectedTime: time));
    }
  }
}

