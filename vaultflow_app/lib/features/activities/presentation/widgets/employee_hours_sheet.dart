import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/features/auth/domain/entities/work_schedule.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class EmployeeHoursSheet extends StatelessWidget {
  final List<WorkSchedule> schedules;
  final VoidCallback? onBack;

  const EmployeeHoursSheet({
    super.key,
    required this.schedules,
    this.onBack,
  });

  static void show(
    BuildContext context, {
    required List<WorkSchedule> schedules,
    VoidCallback? onBack,
  }) {
    SheetScaffold.showSheet(
      context: context,
      builder: (context) => EmployeeHoursSheet(
        schedules: schedules,
        onBack: onBack,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    // Group schedules by date
    final groupedSchedules = <String, List<WorkSchedule>>{};

    for (var schedule in schedules) {
      try {
        final date = DateTime.parse(schedule.start);
        final dateKey = DateFormat('dd/MM/yyyy').format(date);
        if (groupedSchedules[dateKey] == null) {
          groupedSchedules[dateKey] = [];
        }
        groupedSchedules[dateKey]!.add(schedule);
      } catch (e) {
        // Fallback for parsing errors
        continue;
      }
    }

    final sortedKeys = groupedSchedules.keys.toList()
      ..sort((a, b) {
        if (a == 'N/A') return 1;
        if (b == 'N/A') return -1;
        try {
          return DateFormat('dd/MM/yyyy')
              .parse(a)
              .compareTo(DateFormat('dd/MM/yyyy').parse(b));
        } catch (_) {
          return 0;
        }
      });

    final cs = Theme.of(context).colorScheme;

    return SheetScaffold(
      title: context.l10n.activities_hoursDetails,
      onBack: onBack,
      children: [
        _buildHeader(context, cs),
        for (var dateKey in sortedKeys)
          ControlSection.children(
            title: dateKey,
            sectionPadding: EdgeInsets.zero,
            titleItemsSpacing: LayoutConstants.kPageVerticalPadding,
            children: groupedSchedules[dateKey]?.map((s) {
                  final String Function(String) fmt = (str) {
                    try {
                      return DateFormat('HH:mm').format(DateTime.parse(str));
                    } catch (_) {
                      return '';
                    }
                  };

                  return ControlRow(
                    children: [
                      StandardSelector(
                        label: context.l10n.activities_fromTime,
                        value: fmt(s.start),
                        icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                        isSelected: false,
                        onTap: () {},
                      ),
                      StandardSelector(
                        label: context.l10n.activities_toTime,
                        value: fmt(s.end),
                        icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                        isSelected: false,
                        onTap: () {},
                      ),
                    ],
                  );
                }).toList() ??
                [],
          ),
      ],
    );
  }

  Widget _buildHeader(BuildContext context, ColorScheme cs) {
    return Container(
      decoration: BoxDecoration(
        color: cs.primaryContainer,
        shape: BoxShape.circle,
      ),
      width: 80,
      height: 80,
      child: Icon(
        PhosphorIcons.clock(PhosphorIconsStyle.fill),
        size: 40,
        color: cs.onPrimaryContainer,
      ),
    );
  }
}

