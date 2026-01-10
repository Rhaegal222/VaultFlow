import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/containers/bordered_box.dart';
import 'package:vaultflow_app/common/widgets/containers/section.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:vaultflow_app/common/widgets/controls/pickers/picker_adapters.dart';
import 'package:vaultflow_app/common/widgets/layouts/row_layout.dart';
import 'package:vaultflow_app/common/widgets/layouts/tiled_content.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/time/domain/repositories/time_repository.dart';
import 'package:vaultflow_app/features/time/presentation/cubit/time_travel_cubit.dart';
import 'package:vaultflow_app/features/time/presentation/cubit/time_travel_state.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class TimeTravelPage extends StatelessWidget {
  const TimeTravelPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => TimeTravelCubit(
        timeRepository: GetIt.I<TimeRepository>(),
      )..init(),
      child: const _TimeTravelView(),
    );
  }
}

class _TimeTravelView extends StatelessWidget {
  const _TimeTravelView();

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<TimeTravelCubit, TimeTravelState>(
      builder: (context, state) {
        final cs = Theme.of(context).colorScheme;
        final isMocking = state.isMocking;
        final l10n = context.l10n;

        return PageScaffold(
          title: l10n.debug_timeTravel_title,
          showBackButton: true,
          body: TiledPageContent(groups: [
            [
              // Info Section
              ControlSection.children(
                title: l10n.debug_timeTravel_debugger,
                itemSpacing: 16,
                children: [
                  BorderedBox(
                    label: l10n.debug_timeTravel_deviceTime,
                    labelIcon:
                        PhosphorIcons.deviceMobile(PhosphorIconsStyle.light),
                    child: Text(
                      _formatDateTime(state.deviceTime),
                      style: const TextStyle(fontFamily: 'monospace'),
                    ),
                  ),
                  BorderedBox(
                    label: l10n.debug_timeTravel_appTime,
                    labelIcon: PhosphorIcons.clock(PhosphorIconsStyle.fill),
                    labelIconColor: isMocking ? Colors.orange : null,
                    borderColor: isMocking ? Colors.orange : null,
                    backgroundColor:
                        isMocking ? Colors.orange.withValues(alpha: 0.1) : null,
                    child: Text(
                      _formatDateTime(state.appTime),
                      style: TextStyle(
                        fontFamily: 'monospace',
                        fontWeight: FontWeight.bold,
                        color: isMocking ? Colors.orange : null,
                      ),
                    ),
                  ),
                  BorderedBox(
                    label: l10n.debug_timeTravel_offset,
                    labelIcon:
                        PhosphorIcons.arrowsLeftRight(PhosphorIconsStyle.light),
                    child: Text(
                      _formatDuration(state.offset),
                      style: const TextStyle(fontFamily: 'monospace'),
                    ),
                  ),
                ],
              ),

              // Custom Time Selection

              ControlSection.children(
                title: l10n.debug_timeTravel_customTime,
                children: [
                  ControlRow(
                    children: [
                      StandardSelector(
                        label: l10n.debug_timeTravel_date,
                        value: DateFormat('dd/MM/yyyy').format(state.appTime),
                        icon: PhosphorIcons.calendarBlank(
                            PhosphorIconsStyle.light),
                        color: isMocking ? cs.primary : cs.onSurfaceVariant,
                        isSelected: isMocking,
                        onTap: () async {
                          final date =
                              await const DefaultDatePickerAdapter().show(
                            context,
                            initialDate: state.appTime,
                            futureOnly: false,
                          );
                          if (date != null) {
                            // Preserve time components, only update date
                            final newTime = DateTime(
                              date.year,
                              date.month,
                              date.day,
                              state.appTime.hour,
                              state.appTime.minute,
                              state.appTime.second,
                            );
                            if (context.mounted) {
                              context
                                  .read<TimeTravelCubit>()
                                  .setAbsoluteTime(newTime);
                            }
                          }
                        },
                      ),
                      StandardSelector(
                        label: l10n.debug_timeTravel_time,
                        value: DateFormat('HH:mm').format(state.appTime),
                        icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                        color: isMocking ? cs.primary : cs.onSurfaceVariant,
                        isSelected: isMocking,
                        onTap: () async {
                          final time =
                              await const DefaultTimePickerAdapter().show(
                            context,
                            initialTime: TimeOfDay.fromDateTime(state.appTime),
                          );
                          if (time != null) {
                            // Preserve date components, only update time
                            final newTime = DateTime(
                              state.appTime.year,
                              state.appTime.month,
                              state.appTime.day,
                              time.hour,
                              time.minute,
                            );
                            if (context.mounted) {
                              context
                                  .read<TimeTravelCubit>()
                                  .setAbsoluteTime(newTime);
                            }
                          }
                        },
                      ),
                    ],
                  ),
                ],
              ),
              ControlSection.children(
                title: l10n.debug_timeTravel_adjustOffset,
                children: [
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    alignment: WrapAlignment.center,
                    children: [
                      _OffsetButton(
                        label: '-1d',
                        onPressed: () => context
                            .read<TimeTravelCubit>()
                            .updateOffset(const Duration(days: -1)),
                      ),
                      _OffsetButton(
                        label: '-1h',
                        onPressed: () => context
                            .read<TimeTravelCubit>()
                            .updateOffset(const Duration(hours: -1)),
                      ),
                      _OffsetButton(
                        label: '-10m',
                        onPressed: () => context
                            .read<TimeTravelCubit>()
                            .updateOffset(const Duration(minutes: -10)),
                      ),
                      _OffsetButton(
                        label: '+10m',
                        onPressed: () => context
                            .read<TimeTravelCubit>()
                            .updateOffset(const Duration(minutes: 10)),
                      ),
                      _OffsetButton(
                        label: '+1h',
                        onPressed: () => context
                            .read<TimeTravelCubit>()
                            .updateOffset(const Duration(hours: 1)),
                      ),
                      _OffsetButton(
                        label: '+1d',
                        onPressed: () => context
                            .read<TimeTravelCubit>()
                            .updateOffset(const Duration(days: 1)),
                      ),
                    ],
                  ),
                ],
              ),
              if (isMocking) ...[
                ControlButton(
                  label: l10n.debug_timeTravel_reset,
                  icon: PhosphorIcons.arrowCounterClockwise(
                      PhosphorIconsStyle.light),
                  variant: ButtonVariant.outlined,
                  onPressed: () => context.read<TimeTravelCubit>().resetTime(),
                ),
              ],
            ],
          ]),
        );
      },
    );
  }

  String _formatDateTime(DateTime date) {
    return DateFormat('yyyy-MM-dd HH:mm:ss').format(date);
  }

  String _formatDuration(Duration d) {
    if (d.inSeconds == 0) return '0s';
    final duration = d.abs();
    final days = duration.inDays;
    final hours = duration.inHours.remainder(24);
    final minutes = duration.inMinutes.remainder(60);

    final parts = <String>[];
    if (days > 0) parts.add('${days}d');
    if (hours > 0) parts.add('${hours}h');
    if (minutes > 0) parts.add('${minutes}m');

    if (parts.isEmpty && duration.inSeconds > 0) {
      parts.add('${duration.inSeconds}s');
    }

    final sign = d.isNegative ? '-' : '+';
    return '$sign${parts.join(' ')}';
  }
}

class _OffsetButton extends StatelessWidget {
  final String label;
  final VoidCallback onPressed;

  const _OffsetButton({
    required this.label,
    required this.onPressed,
  });

  @override
  Widget build(BuildContext context) {
    return ActionChip(
      label: Text(label),
      onPressed: onPressed,
      visualDensity: VisualDensity.compact,
    );
  }
}

