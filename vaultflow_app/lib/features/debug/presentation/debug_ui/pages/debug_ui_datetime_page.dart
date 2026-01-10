// lib/features/debug/presentation/debug_ui/pages/debug_ui_datetime_page.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_datetime_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_datetime_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/widgets/class_label_widget.dart';

import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:get_it/get_it.dart';

class DebugUiDatetimePage extends StatelessWidget {
  const DebugUiDatetimePage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DebugUiDatetimeCubit>(
      create: (_) => GetIt.I<DebugUiDatetimeCubit>(),
      child: const _DebugUiDatetimeView(),
    );
  }
}

class _DebugUiDatetimeView extends StatelessWidget {
  const _DebugUiDatetimeView();

  @override
  Widget build(BuildContext context) {
    return PageScaffold(
      title: context.l10n.debug_datetime_title,
      showBackButton: true,
      body: TiledPageBody(
        groups: [
          [
            BlocBuilder<DebugUiDatetimeCubit, DebugUiDatetimeState>(
              builder: (context, state) {
                final cubit = context.read<DebugUiDatetimeCubit>();
                return ControlSection.children(
                  title: context.l10n.debug_datetime_sectionDate,
                  itemSpacing: 12,
                  children: [
                    ClassLabelWidget(
                      className: 'DateControl (Standard)',
                      child: DateControl(
                        label: context.l10n.debug_datetime_labelBirthDate,
                        subtitle:
                            context.l10n.debug_datetime_subtitleSelectDate,
                        icon: PhosphorIcons.calendarBlank(
                            PhosphorIconsStyle.light),
                        color: FeatureColors.colorForKey('ui.datetime.date',
                            group: 'blue'),
                        selectedDate: state.selectedDate,
                        onDateChanged: cubit.updateDate,
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'DateControl (Min/Max Constraints)',
                      child: DateControl(
                        label: context.l10n.debug_datetime_labelDeadline,
                        subtitle:
                            context.l10n.debug_datetime_subtitleWithin30Days,
                        icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
                        color: FeatureColors.colorForKey('ui.datetime.deadline',
                            group: 'red'),
                        selectedDate: state.selectedDate,
                        onDateChanged: cubit.updateDate,
                      ),
                    ),
                  ],
                );
              },
            )
          ],
          [
            BlocBuilder<DebugUiDatetimeCubit, DebugUiDatetimeState>(
              builder: (context, state) {
                final cubit = context.read<DebugUiDatetimeCubit>();
                return ControlSection.children(
                  title: context.l10n.debug_datetime_sectionTime,
                  itemSpacing: 12,
                  children: [
                    ClassLabelWidget(
                      className: 'TimeControl',
                      child: TimeControl(
                        label: context.l10n.debug_datetime_labelStartTime,
                        subtitle:
                            context.l10n.debug_datetime_subtitleSelectTime,
                        icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                        color: FeatureColors.colorForKey('ui.datetime.time',
                            group: 'orange'),
                        selectedTime: state.selectedTime,
                        onTimeChanged: cubit.updateTime,
                      ),
                    ),
                  ],
                );
              },
            )
          ],
          [
            ControlSection.children(
              title: context.l10n.debug_datetime_sectionCombinations,
              itemSpacing: 12,
              children: [
                ClassLabelWidget(
                  className: 'ControlRow (Date + Time)',
                  child: ControlRow(
                    children: [
                      BlocBuilder<DebugUiDatetimeCubit, DebugUiDatetimeState>(
                        builder: (context, state) {
                          return DateControl(
                            label: context.l10n.debug_datetime_labelDate,
                            selectedDate: state.selectedDate,
                            onDateChanged:
                                context.read<DebugUiDatetimeCubit>().updateDate,
                            icon: PhosphorIcons.calendarBlank(
                                PhosphorIconsStyle.light), // Required
                            color: FeatureColors.colorForKey('ui.datetime.date',
                                group: 'blue'), // Required
                          );
                        },
                      ),
                      BlocBuilder<DebugUiDatetimeCubit, DebugUiDatetimeState>(
                        builder: (context, state) {
                          return TimeControl(
                            label: context.l10n.debug_datetime_labelTime,
                            selectedTime: state.selectedTime,
                            onTimeChanged:
                                context.read<DebugUiDatetimeCubit>().updateTime,
                            icon: PhosphorIcons.clock(
                                PhosphorIconsStyle.light), // Required
                            color: FeatureColors.colorForKey('ui.datetime.time',
                                group: 'orange'), // Required
                          );
                        },
                      ),
                    ],
                  ),
                ),
              ],
            )
          ],
        ],
      ),
    );
  }
}

