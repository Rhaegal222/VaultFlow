// lib/features/debug/presentation/debug_ui/pages/debug_ui_selection_page.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_selection_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_selection_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/widgets/class_label_widget.dart';

import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:get_it/get_it.dart';

class DebugUiSelectionPage extends StatelessWidget {
  const DebugUiSelectionPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DebugUiSelectionCubit>(
      create: (_) => GetIt.I<DebugUiSelectionCubit>(),
      child: const _DebugUiSelectionView(),
    );
  }
}

class _DebugUiSelectionView extends StatelessWidget {
  const _DebugUiSelectionView();

  @override
  Widget build(BuildContext context) {
    return TiledPageScaffold(
      title: context.l10n.debug_selection_title,
      showBackButton: true,
      groups: [
        [
          BlocBuilder<DebugUiSelectionCubit, DebugUiSelectionState>(
            builder: (context, state) {
              final cubit = context.read<DebugUiSelectionCubit>();
              return ControlSection.children(
                children: [
                  ClassLabelWidget(
                    className: 'ToggleControl',
                    child: ToggleControl(
                      label: context.l10n.debug_selection_labelNotifications,
                      subtitle:
                          context.l10n.debug_selection_subtitleNotifications,
                      icon: PhosphorIcons.bell(PhosphorIconsStyle.light),
                      color: FeatureColors.colorForKey('ui.selection.toggle',
                          group: 'purple'),
                      value: state.toggleValue,
                      onChanged: cubit.togglePush,
                    ),
                  ),
                  ClassLabelWidget(
                    className: 'ControlSheet',
                    child: ControlSheet(
                      label: context.l10n.debug_selection_labelCategory,
                      hint: context.l10n.debug_selection_hintCategory,
                      icon: PhosphorIcons.squaresFour(PhosphorIconsStyle.light),
                      color: FeatureColors.colorForKey('ui.selection.sheet',
                          group: 'blue'),
                      sections: [
                        OptionSection.items(
                          header: context.l10n.debug_selection_headerCategories,
                          items: [
                            OptionItem(
                              value: 'opzione1',
                              label: context.l10n.debug_selection_option1,
                              leading: PhosphorIcons.squaresFour(
                                  PhosphorIconsStyle.light),
                            ),
                            OptionItem(
                              value: 'opzione2',
                              label: context.l10n.debug_selection_option2,
                              leading: PhosphorIcons.squaresFour(
                                  PhosphorIconsStyle.light),
                            ),
                            OptionItem(
                              value: 'opzione3',
                              label: context.l10n.debug_selection_option3,
                              leading: PhosphorIcons.squaresFour(
                                  PhosphorIconsStyle.light),
                              color: Colors.green,
                            ),
                          ],
                        ),
                      ],
                      value: state.selectedValue,
                      onChanged: cubit.selectCategory,
                      sheetTitle: context.l10n.debug_selection_sheetTitle,
                      actionLabel: context.l10n.debug_selection_sheetReset,
                      actionIcon: PhosphorIcons.trash(PhosphorIconsStyle.light),
                      onAction: () => cubit.selectCategory(null),
                      trailingBuilder: (selected) => selected
                          ? const Icon(Icons.check_circle,
                              size: 20, color: Colors.green)
                          : const Icon(Icons.arrow_drop_down, size: 24),
                    ),
                  ),
                ],
              );
            },
          )
        ]
      ],
    );
  }
}

