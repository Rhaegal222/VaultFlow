import 'package:equatable/equatable.dart';
import 'package:flutter/material.dart';

class DebugUiDatetimeState extends Equatable {
  final DateTime? selectedDate;
  final TimeOfDay? selectedTime;

  const DebugUiDatetimeState({
    this.selectedDate,
    this.selectedTime,
  });

  DebugUiDatetimeState copyWith({
    DateTime? selectedDate,
    TimeOfDay? selectedTime,
    bool clearDate = false,
    bool clearTime = false,
  }) {
    return DebugUiDatetimeState(
      selectedDate: clearDate ? null : (selectedDate ?? this.selectedDate),
      selectedTime: clearTime ? null : (selectedTime ?? this.selectedTime),
    );
  }

  @override
  List<Object?> get props => [selectedDate, selectedTime];
}
