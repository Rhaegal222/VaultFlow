import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/pickers/date_picker.dart';
import 'package:vaultflow_app/common/widgets/controls/pickers/time_picker.dart';

abstract class DatePickerAdapter {
  Future<DateTime?> show(
    BuildContext context, {
    DateTime? initialDate,
    bool futureOnly,
  });
}

class DefaultDatePickerAdapter implements DatePickerAdapter {
  const DefaultDatePickerAdapter();

  @override
  Future<DateTime?> show(
    BuildContext context, {
    DateTime? initialDate,
    bool futureOnly = false,
  }) {
    return showDialog<DateTime>(
      context: context,
      barrierColor: Colors.black54,
      barrierDismissible: true,
      builder: (ctx) => Dialog(
        backgroundColor: Theme.of(ctx).colorScheme.surface,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        child: DatePicker(
          initialDate: initialDate ?? DateTime.now(),
          futureOnly: futureOnly,
        ),
      ),
    );
  }
}

abstract class TimePickerAdapter {
  Future<TimeOfDay?> show(BuildContext context, {TimeOfDay? initialTime});
}

class DefaultTimePickerAdapter implements TimePickerAdapter {
  const DefaultTimePickerAdapter();

  @override
  Future<TimeOfDay?> show(BuildContext context, {TimeOfDay? initialTime}) {
    return showDialog<TimeOfDay>(
      context: context,
      barrierColor: Colors.black54,
      barrierDismissible: true,
      builder: (ctx) => Dialog(
        backgroundColor: Theme.of(ctx).colorScheme.surface,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        child: TimePicker(initialTime: initialTime ?? TimeOfDay.now()),
      ),
    );
  }
}

