// lib/features/debug/presentation/debug_ui/pages/debug_ui_loaders_page.dart

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_loaders_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_loaders_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/widgets/class_label_widget.dart';

import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:get_it/get_it.dart';

class DebugUiLoadersPage extends StatelessWidget {
  const DebugUiLoadersPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DebugUiLoadersCubit>(
      create: (_) => GetIt.I<DebugUiLoadersCubit>(),
      child: const _DebugUiLoadersView(),
    );
  }
}

class _DebugUiLoadersView extends StatelessWidget {
  const _DebugUiLoadersView();

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;

    return PageScaffold(
      title: context.l10n.debug_loaders_title,
      showBackButton: true,
      body: TiledPageBody(
        groups: [
          [
            BlocBuilder<DebugUiLoadersCubit, DebugUiLoadersState>(
              builder: (context, state) {
                return ControlSection.children(
                  title: context.l10n.debug_loaders_sectionCircular,
                  itemSpacing: 12,
                  children: [
                    ClassLabelWidget(
                      className: 'CircularLoaderControl.indeterminate (Medium)',
                      child: _buildProgressCard(
                        tt,
                        cs,
                        label: context.l10n.debug_loaders_labelLoading,
                        color: FeatureColors.colorForKey('ui.loaders.circular1',
                            group: 'blue'),
                        child: const CircularLoaderControl.indeterminate(
                          size: CircularLoaderSize.medium,
                        ),
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'CircularLoaderControl.determinate (Large)',
                      child: _buildProgressCard(
                        tt,
                        cs,
                        label: context.l10n.debug_loaders_labelDownload,
                        subtitle: '${(state.circularProgress * 100).toInt()}%',
                        color: FeatureColors.colorForKey('ui.loaders.circular2',
                            group: 'green'),
                        child: CircularLoaderControl.determinate(
                          value: state.circularProgress,
                          size: CircularLoaderSize.large,
                        ),
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'CircularLoaderControl.indeterminate (Small)',
                      child: _buildProgressCard(
                        tt,
                        cs,
                        label: context.l10n.debug_loaders_labelQuickLoading,
                        color: FeatureColors.colorForKey('ui.loaders.circular3',
                            group: 'purple'),
                        child: const CircularLoaderControl.indeterminate(
                          size: CircularLoaderSize.small,
                        ),
                      ),
                    ),
                  ],
                );
              },
            )
          ],
          [
            BlocBuilder<DebugUiLoadersCubit, DebugUiLoadersState>(
              builder: (context, state) {
                return ControlSection.children(
                  title: context.l10n.debug_loaders_sectionLinear,
                  itemSpacing: 12,
                  children: [
                    ClassLabelWidget(
                      className: 'LinearLoaderControl.indeterminate (Thin)',
                      child: _buildProgressCard(
                        tt,
                        cs,
                        label: context.l10n.debug_loaders_labelSync,
                        color: FeatureColors.colorForKey('ui.loaders.linear1',
                            group: 'teal'),
                        child: const LinearLoaderControl.indeterminate(
                          thickness: LinearLoaderThickness.thin,
                        ),
                      ),
                    ),
                    ClassLabelWidget(
                      className:
                          'LinearLoaderControl.determinate (Normal, labels left/right)',
                      child: _buildProgressCard(
                        tt,
                        cs,
                        label: context.l10n.debug_loaders_labelUpload,
                        subtitle:
                            '${(state.linearProgress * 100).toInt()}% ${context.l10n.debug_loaders_completed}',
                        color: FeatureColors.colorForKey('ui.loaders.linear2',
                            group: 'orange'),
                        child: LinearLoaderControl.determinate(
                          value: state.linearProgress,
                          thickness: LinearLoaderThickness.normal,
                          leftLabel:
                              '${(state.linearProgress * 500).toInt()} MB',
                          rightLabel: '500 MB',
                        ),
                      ),
                    ),
                    ClassLabelWidget(
                      className: 'LinearLoaderControl.determinate (Thick)',
                      child: _buildProgressCard(
                        tt,
                        cs,
                        label: context.l10n.debug_loaders_labelProcessing,
                        color: FeatureColors.colorForKey('ui.loaders.linear3',
                            group: 'pink'),
                        child: LinearLoaderControl.determinate(
                          value: state.linearProgress,
                          thickness: LinearLoaderThickness.thick,
                        ),
                      ),
                    ),
                  ],
                );
              },
            )
          ],
          [
            ControlSection.children(
              title: context.l10n.debug_loaders_sectionCustom,
              itemSpacing: 12,
              children: [
                ClassLabelWidget(
                  className: 'AnimatedDotsLoader',
                  child: _buildProgressCard(
                    tt,
                    cs,
                    label: context.l10n.debug_loaders_labelAnimated,
                    color: FeatureColors.colorForKey('ui.loaders.dots',
                        group: 'indigo'),
                    child: const AnimatedDotsLoader(
                      size: 10,
                      spacing: 8,
                    ),
                  ),
                ),
              ],
            )
          ],
          [
            ControlSection.children(
              title: context.l10n.debug_loaders_sectionInline,
              itemSpacing: 12,
              children: [
                ClassLabelWidget(
                  className: 'ButtonControl (isLoading)',
                  child: ControlButton(
                    label: context.l10n.debug_loaders_labelSaving,
                    icon:
                        PhosphorIcons.downloadSimple(PhosphorIconsStyle.light),
                    variant: ButtonVariant.filled,
                    isLoading: true,
                    onPressed: null,
                  ),
                ),
                ClassLabelWidget(
                  className: 'Inline CircularLoaderControl.small',
                  child: _buildProgressCard(
                    tt,
                    cs,
                    label: context.l10n.debug_loaders_labelDataUpdate,
                    color: FeatureColors.colorForKey('ui.loaders.inline',
                        group: 'cyan'),
                    child: Row(
                      children: [
                        const CircularLoaderControl.indeterminate(
                          size: CircularLoaderSize.small,
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            context.l10n.debug_loaders_backgroundSync,
                            style: tt.bodyMedium,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            )
          ],
        ],
      ),
    );
  }

  Widget _buildProgressCard(
    TextTheme tt,
    ColorScheme cs, {
    required String label,
    String? subtitle,
    required Color color,
    required Widget child,
  }) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: cs.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: cs.shadow.withValues(alpha: 0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header con icona e testi
          Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  PhosphorIcons.spinner(PhosphorIconsStyle.light),
                  size: 22,
                  color: color,
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      label,
                      style: tt.titleSmall?.copyWith(
                        fontWeight: FontWeight.w600,
                        color: cs.onSurface,
                      ),
                    ),
                    if (subtitle != null) ...[
                      const SizedBox(height: 4),
                      Text(
                        subtitle,
                        style: tt.bodySmall?.copyWith(
                          color: cs.onSurfaceVariant,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          // Area evidenziata per il contenuto principale (loader centrato)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(vertical: 32, horizontal: 24),
            decoration: BoxDecoration(
              color: cs.surfaceContainerLow,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: cs.shadow.withValues(alpha: 0.1),
                width: 1,
              ),
            ),
            child: Center(
              child: child,
            ),
          ),
        ],
      ),
    );
  }
}

