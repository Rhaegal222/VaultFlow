import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/control_sheet.dart'; // For SheetScaffold
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/dashboard/presentation/widgets/presence_card.dart'; // For TimeSlot

class PresenceDetailsSheet extends StatelessWidget {
  final List<TimeSlot> slots;

  const PresenceDetailsSheet({super.key, required this.slots});

  static Future<void> show(BuildContext context, List<TimeSlot> slots) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (context) => PresenceDetailsSheet(slots: slots),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return SheetScaffold(
      title: context.l10n.dashboard_scheduleTitle,
      children: [
        _buildStatsRow(context, cs),
        Text(
          context.l10n.dashboard_timeSlots,
          style: tt.titleSmall?.copyWith(
            fontWeight: FontWeight.w600,
            color: cs.onSurface,
          ),
        ),
        ListView.separated(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          itemCount: slots.length,
          itemBuilder: (context, index) {
            final slot = slots[index];
            final label = slots.length == 2
                ? (index == 0
                    ? context.l10n.dashboard_morning
                    : context.l10n.dashboard_afternoon)
                : context.l10n.dashboard_shift(index + 1);

            return Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: cs.surfaceContainerLow,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: cs.outlineVariant.withValues(alpha: 0.5),
                  width: 1,
                ),
              ),
              child: _TimeSlotRow(slot: slot, label: label),
            );
          },
          separatorBuilder: (_, __) => const SizedBox(height: 8),
        ),
      ],
    );
  }

  Widget _buildStatsRow(BuildContext context, ColorScheme cs) {
    BoxDecoration box(ColorScheme cs) => BoxDecoration(
          color: cs.surfaceContainerLow,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: cs.outlineVariant.withValues(alpha: 0.5),
            width: 1,
          ),
        );

    return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(12),
        decoration: box(cs),
        child: Row(
          children: [
            Expanded(
              child: _StatItem(
                label: context.l10n.dashboard_totalHours,
                value: _getTotalWorkingHours(),
                icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                color: cs.primary,
              ),
            ),
            Container(
              height: 32,
              width: 1,
              color: cs.outlineVariant,
              margin: const EdgeInsets.symmetric(horizontal: 16),
            ),
            Expanded(
              child: _StatItem(
                label: context.l10n.dashboard_shifts,
                value: '${slots.length}',
                icon: PhosphorIcons.timer(PhosphorIconsStyle.light),
                color: cs.primary,
              ),
            ),
          ],
        ));
  }

  String _getTotalWorkingHours() {
    if (slots.isEmpty) return '0h';
    final totalDuration = slots
        .map((s) => s.duration)
        .reduce((value, element) => value + element);

    final totalMinutes = totalDuration.inMinutes;

    if (totalMinutes == 0) return '0h';

    final hours = totalMinutes ~/ 60;
    final minutes = totalMinutes % 60;

    final parts = <String>[];
    if (hours > 0) {
      parts.add('${hours}h');
    }
    if (minutes > 0) {
      parts.add('${minutes}m');
    }

    return parts.join(' ');
  }
}

class _TimeSlotRow extends StatelessWidget {
  final TimeSlot slot;
  final String label;

  const _TimeSlotRow({required this.slot, required this.label});

  IconData _getSlotIcon(BuildContext context) {
    if (slot.start.hour < 13) {
      return PhosphorIcons.sun(PhosphorIconsStyle.light);
    }
    return PhosphorIcons.moonStars(PhosphorIconsStyle.light);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Row(
      children: [
        Container(
          width: 40,
          height: 40,
          decoration: BoxDecoration(
            color: cs.primary.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Icon(_getSlotIcon(context), color: cs.primary, size: 20),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: tt.bodyMedium?.copyWith(
                  fontWeight: FontWeight.w600,
                  color: cs.onSurface,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                '${slot.formattedStart} – ${slot.formattedEnd}',
                style: tt.bodySmall?.copyWith(
                  color: cs.onSurfaceVariant,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ],
          ),
        ),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
          decoration: BoxDecoration(
            color: cs.primary.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Text(
            slot.formattedDuration,
            style: tt.bodySmall?.copyWith(
              color: cs.primary,
              fontSize: 12,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
      ],
    );
  }
}

class _StatItem extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;

  const _StatItem({
    required this.label,
    required this.value,
    required this.icon,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;

    return Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Icon(icon, size: 20, color: color),
        const SizedBox(height: 4),
        Text(
          value,
          style: tt.bodyMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: color,
          ),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: tt.bodySmall?.copyWith(
            color: theme.colorScheme.onSurfaceVariant,
          ),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }
}

