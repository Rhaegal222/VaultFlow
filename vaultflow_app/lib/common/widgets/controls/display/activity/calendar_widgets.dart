import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

class MonthlyCalendarControl extends UiControl {
  final DateTime selectedDate;
  final List<DateTime> highlightedDates;
  final ValueChanged<DateTime>? onDateSelected;

  const MonthlyCalendarControl({
    super.key,
    required this.selectedDate,
    this.highlightedDates = const [],
    this.onDateSelected,
    super.label,
    super.isEnabled,
  });

  @override
  Widget buildCore(BuildContext context) {
    // Simplified monthly calendar implementation
    return Column(
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            IconButton(
              icon: const Icon(Icons.chevron_left),
              onPressed: isEnabled ? () {} : null,
            ),
            Text(
              'November 2025',
              style: Theme.of(context).textTheme.titleMedium,
            ),
            IconButton(
              icon: const Icon(Icons.chevron_right),
              onPressed: isEnabled ? () {} : null,
            ),
          ],
        ),
        const SizedBox(height: 16),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 7,
            mainAxisSpacing: 8,
            crossAxisSpacing: 8,
          ),
          itemCount: 30, // Example for November
          itemBuilder: (context, index) {
            final day = index + 1;
            final date = DateTime(2025, 11, day);
            final isSelected = date.day == selectedDate.day;
            final isHighlighted = highlightedDates.any((d) => d.day == day);

            return GestureDetector(
              onTap: isEnabled ? () => onDateSelected?.call(date) : null,
              child: Container(
                decoration: BoxDecoration(
                  color: isSelected
                      ? Theme.of(context).colorScheme.primary
                      : isHighlighted
                          ? Theme.of(context).colorScheme.primaryContainer
                          : null,
                  shape: BoxShape.circle,
                  border: isSelected
                      ? null
                      : Border.all(
                          color: Theme.of(context).colorScheme.outlineVariant,
                        ),
                ),
                alignment: Alignment.center,
                child: Text(
                  '$day',
                  style: TextStyle(
                    color: isSelected
                        ? Theme.of(context).colorScheme.onPrimary
                        : Theme.of(context).colorScheme.onSurface,
                  ),
                ),
              ),
            );
          },
        ),
      ],
    );
  }
}

