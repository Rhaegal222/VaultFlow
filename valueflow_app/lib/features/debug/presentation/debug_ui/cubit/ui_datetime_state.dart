// lib/features/debug/presentation/debug_ui/cubit/ui_datetime_state.dart

import 'package:equatable/equatable.dart';

class UiDatetimeState extends Equatable {
  final DateTime? selectedDate;
  final TimeOfDay? selectedTime;

  const UiDatetimeState({
    this.selectedDate,
    this.selectedTime,
  });

  UiDatetimeState copyWith({
    DateTime? selectedDate,
    TimeOfDay? selectedTime,
  }) {
    return UiDatetimeState(
      selectedDate: selectedDate ?? this.selectedDate,
      selectedTime: selectedTime ?? this.selectedTime,
    );
  }

  @override
  List<Object?> get props => [selectedDate, selectedTime];
}

class TimeOfDay extends Equatable {
  final int hour;
  final int minute;

  const TimeOfDay({required this.hour, required this.minute});

  @override
  List<Object?> get props => [hour, minute];

  @override
  String toString() =>
      '${hour.toString().padLeft(2, '0')}:${minute.toString().padLeft(2, '0')}';
}
