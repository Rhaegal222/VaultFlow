// lib/features/debug/presentation/debug_ui/pages/debug_ui_layout_actions_page.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_layout_actions_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_layout_actions_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/widgets/class_label_widget.dart';

import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:get_it/get_it.dart';

class DebugUiLayoutActionsPage extends StatelessWidget {
  const DebugUiLayoutActionsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DebugUiLayoutActionsCubit>(
      create: (_) => GetIt.I<DebugUiLayoutActionsCubit>(),
      child: const _DebugUiLayoutActionsView(),
    );
  }
}

class _DebugUiLayoutActionsView extends StatefulWidget {
  const _DebugUiLayoutActionsView();

  @override
  State<_DebugUiLayoutActionsView> createState() =>
      _DebugUiLayoutActionsViewState();
}

class _DebugUiLayoutActionsViewState extends State<_DebugUiLayoutActionsView> {
  late final TextEditingController _textareaController2;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _textareaController2 = TextEditingController(
      text: 'Testo di esempio per il controllo annidato.',
    );
  }

  @override
  void dispose() {
    _textareaController2.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return PageScaffold(
      title: context.l10n.debug_layout_title,
      showBackButton: true,
      body: TiledPageBody(
        groups: [
          [
            BlocBuilder<DebugUiLayoutActionsCubit, DebugUiLayoutActionsState>(
              builder: (context, state) {
                final cubit = context.read<DebugUiLayoutActionsCubit>();
                return ControlSection.children(
                  title: context.l10n.debug_layout_sectionButtons,
                  itemSpacing: 12,
                  children: [
                    ClassLabelWidget(
                      className: 'ButtonControl (Default)',
                      child: ControlButton(
                        label: context.l10n.debug_layout_buttonSave,
                        icon: PhosphorIcons.downloadSimple(
                            PhosphorIconsStyle.light),
                        onPressed: cubit.startLoading,
                        isLoading: state.isLoading,
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'ButtonControl (Outline)',
                      child: ControlButton(
                        label: context.l10n.debug_layout_buttonCancel,
                        variant: ButtonVariant.outlined,
                        onPressed: () {},
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'ButtonControl (Destructive)',
                      child: ControlButton(
                        label: context.l10n.debug_layout_buttonDelete,
                        icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
                        variant: ButtonVariant.filled,
                        isDestructive: true,
                        onPressed: () {},
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'ButtonControl (Link)',
                      child: ControlButton(
                        label: context.l10n.debug_layout_buttonHelp,
                        icon: PhosphorIcons.info(PhosphorIconsStyle.light),
                        variant: ButtonVariant.link,
                        onPressed: () {},
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'ButtonControl (Disabled)',
                      child: ControlButton(
                        label: context.l10n.debug_layout_buttonDisabled,
                        icon: PhosphorIcons.pulse(PhosphorIconsStyle.light),
                        isEnabled: false,
                        onPressed: null,
                      ),
                    ),
                  ],
                );
              },
            )
          ],
          [
            BlocBuilder<DebugUiLayoutActionsCubit, DebugUiLayoutActionsState>(
              builder: (context, state) {
                final cubit = context.read<DebugUiLayoutActionsCubit>();
                return ControlSection.children(
                  title: context.l10n.debug_layout_sectionBase,
                  children: [
                    ClassLabelWidget(
                      className: 'NavigationControl',
                      child: NavigationControl(
                        label: context.l10n.debug_layout_navSettings,
                        subtitle: context.l10n.debug_layout_navSettingsSub,
                        icon: PhosphorIcons.gear(PhosphorIconsStyle.light),
                        color: FeatureColors.colorForKey(
                            'ui.layout.nav.settings',
                            group: 'indigo'),
                        onTap: () {},
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'ControlRow',
                      child: ControlRow(
                        children: [
                          ControlButton(
                            label: context.l10n.debug_layout_canvasLeft,
                            onPressed: () =>
                                _showDemoOffcanvas(OffcanvasPosition.left),
                          ),
                          ControlButton(
                            label: context.l10n.debug_layout_canvasRight,
                            onPressed: () =>
                                _showDemoOffcanvas(OffcanvasPosition.right),
                          ),
                        ],
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'SwipeControl',
                      child: SwipeControl(
                        label: context.l10n.debug_layout_swipeLabel,
                        subtitle: context.l10n.debug_layout_swipeSubtitle,
                        icon: Icons.swipe_rounded,
                        color: FeatureColors.colorForKey('ui.layout.swipe',
                            group: 'teal'),
                        selected: state.swipeSelected,
                        onTap: () {},
                        onLongPress: cubit.toggleSwipe,
                        onSwipeRight: SwipeAction(
                          icon: Icons.check_rounded,
                          label: context.l10n.debug_layout_swipeApprove,
                          color: Colors.green,
                          onTriggered: () async {},
                        ),
                        onSwipeLeft: SwipeAction(
                          icon: Icons.close_rounded,
                          label: context.l10n.debug_layout_swipeReject,
                          color: Colors.red,
                          onTriggered: () async {},
                        ),
                      ),
                    ),
                  ],
                );
              },
            )
          ],
          [
            BlocBuilder<DebugUiLayoutActionsCubit, DebugUiLayoutActionsState>(
              builder: (context, state) {
                final cubit = context.read<DebugUiLayoutActionsCubit>();
                return ControlSection.children(
                  title: context.l10n.debug_layout_sectionCustom,
                  children: [
                    ClassLabelWidget(
                      className: 'CustomControl',
                      child: CustomControl(
                        label: context.l10n.debug_layout_customAdvanced,
                        icon: PhosphorIcons.funnel(PhosphorIconsStyle.light),
                        color: FeatureColors.colorForKey(
                            'ui.layout.custom.advanced',
                            group: 'blue'),
                        isExpanded: state.isExpanded,
                        onTap: cubit.toggleExpanded,
                        child: Padding(
                          padding: const EdgeInsets.only(top: 8.0),
                          child: Text(
                            context.l10n.debug_layout_customAdvancedContent,
                            style: TextStyle(color: cs.onSurfaceVariant),
                          ),
                        ),
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'CustomControl (with Pillow)',
                      child: CustomControl(
                        label: context.l10n.debug_layout_customLabel,
                        icon: PhosphorIcons.funnel(PhosphorIconsStyle.light),
                        color: FeatureColors.colorForKey(
                            'ui.layout.custom.pill',
                            group: 'teal'),
                        pillColor: FeatureColors.colorForKey(
                            'ui.layout.custom.pill.bg',
                            group: 'amber'),
                        pillText: context.l10n.debug_layout_pillowLabel,
                        isExpanded: state.isExpanded2,
                        onTap: cubit.toggleExpanded2,
                        child: Padding(
                          padding: const EdgeInsets.only(top: 8.0),
                          child: Text(
                            context.l10n.debug_layout_customLabelContent,
                            style: TextStyle(color: cs.onSurfaceVariant),
                          ),
                        ),
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'CustomControl (with Textarea)',
                      child: CustomControl(
                        label: context.l10n.debug_layout_customTextarea,
                        icon: PhosphorIcons.funnel(PhosphorIconsStyle.light),
                        color: FeatureColors.colorForKey(
                            'ui.layout.custom.textarea',
                            group: 'deepPurple'),
                        isExpanded: state.isExpanded3,
                        onTap: cubit.toggleExpanded3,
                        child: Padding(
                          padding: const EdgeInsets.only(top: 8.0),
                          child: TextControl(
                            label:
                                context.l10n.debug_layout_customTextareaLabel,
                            controller: _textareaController2,
                            isTextarea: true,
                            minLines: 3,
                            placeholder: 'Scrivi qui le tue note...',
                          ),
                        ),
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'CustomControl (Pillow & FileControl)',
                      child: CustomControl(
                        label: context.l10n.debug_layout_customFile,
                        icon: Icons.attach_file,
                        color: FeatureColors.colorForKey(
                            'ui.layout.custom.file',
                            group: 'cyan'),
                        pillText: context.l10n.debug_layout_pillowOptional,
                        pillColor: Colors.blueAccent,
                        isExpanded: state.isExpanded4,
                        onTap: cubit.toggleExpanded4,
                        child: Padding(
                          padding: const EdgeInsets.only(top: 8.0),
                          child: FileControl(
                            label: context.l10n.debug_layout_customFileLabel,
                            icon: Icons.attach_file,
                            color: cs.primary,
                            files: state.files,
                            allowedExtensions: const ['pdf', 'jpg', 'png'],
                            maxFileSizeMB: 20,
                            onChanged: cubit.updateFiles,
                          ),
                        ),
                      ),
                    ),
                  ],
                );
              },
            )
          ],
        ],
      ),
    );
  }

  void _showDemoOffcanvas(OffcanvasPosition position) {
    ControlOffcanvas.show(
      context: context,
      position: position,
      child: Container(
        color: Theme.of(context).scaffoldBackgroundColor,
        child: Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                PhosphorIcons.plant(PhosphorIconsStyle.light),
                size: 64,
              ),
              const SizedBox(height: 24),
              Text(
                context.l10n.debug_layout_offcanvasTitle,
                style:
                    const TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 16),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 24),
                child: Text(
                  context.l10n.debug_layout_offcanvasContent,
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 16),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

