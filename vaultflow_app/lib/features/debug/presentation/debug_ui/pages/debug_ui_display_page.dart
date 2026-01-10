// lib/features/debug/presentation/debug_ui/pages/debug_ui_display_page.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/detail_button_control.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/controls/display/activity/calendar_widgets.dart';
import 'package:vaultflow_app/common/widgets/controls/display/activity/detail_widgets.dart';
import 'package:vaultflow_app/common/widgets/controls/display/activity/navigation_widgets.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_display_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/cubit/debug_ui_display_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_ui/widgets/class_label_widget.dart';
import 'package:vaultflow_app/common/widgets/controls/display/activity/horizontal_date_selector_control.dart';
import 'package:get_it/get_it.dart';

class DebugUiDisplayPage extends StatelessWidget {
  const DebugUiDisplayPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DebugUiDisplayCubit>(
      create: (_) => GetIt.I<DebugUiDisplayCubit>(),
      child: const _DebugUiDisplayView(),
    );
  }
}

class _DebugUiDisplayView extends StatelessWidget {
  const _DebugUiDisplayView();

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;
    final l10n = context.l10n;

    return PageScaffold(
      title: l10n.debug_display_title,
      showBackButton: true,
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // STATUS BADGE SECTION
          ControlSection.children(
            title: l10n.debug_display_sectionBadges,
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'StatusBadgeControl (Variant: dot)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_badgeDot,
                  description: l10n.debug_display_badgeDotDesc,
                  child: Wrap(
                    spacing: 12,
                    runSpacing: 12,
                    children: [
                      StatusBadgeControl(
                        status: l10n.debug_display_statusHigh,
                        variant: BadgeVariant.dot,
                      ),
                      StatusBadgeControl(
                        status: l10n.debug_display_statusMedium,
                        variant: BadgeVariant.dot,
                      ),
                      StatusBadgeControl(
                        status: l10n.debug_display_statusLow,
                        variant: BadgeVariant.dot,
                      ),
                    ],
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'StatusBadgeControl (Variant: filled)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_badgeFilled,
                  description: l10n.debug_display_badgeFilledDesc,
                  child: Wrap(
                    spacing: 12,
                    runSpacing: 12,
                    children: [
                      StatusBadgeControl(
                        status: l10n.debug_display_statusTodo,
                        variant: BadgeVariant.filled,
                      ),
                      StatusBadgeControl(
                        status: l10n.debug_display_statusInProgress,
                        variant: BadgeVariant.filled,
                      ),
                      StatusBadgeControl(
                        status: l10n.debug_display_statusCompleted,
                        variant: BadgeVariant.filled,
                      ),
                    ],
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'StatusBadgeControl (Variant: outline)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_badgeOutline,
                  description: l10n.debug_display_badgeOutlineDesc,
                  child: Wrap(
                    spacing: 12,
                    runSpacing: 12,
                    children: [
                      StatusBadgeControl(
                        status: l10n.debug_display_statusLow,
                        variant: BadgeVariant.outline,
                      ),
                      StatusBadgeControl(
                        status: l10n.debug_display_statusInProgress,
                        variant: BadgeVariant.outline,
                      ),
                      StatusBadgeControl(
                        status: l10n.debug_display_statusHigh,
                        variant: BadgeVariant.outline,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 24),

          // AVATAR GROUP SECTION
          ControlSection.children(
            title: l10n.debug_display_sectionAvatars,
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'AvatarGroupControl (3 avatars)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_avatarSmall,
                  description: l10n.debug_display_avatarSmallDesc,
                  child: AvatarGroupControl(
                    avatarUrls: const ['A', 'B', 'C'],
                    maxVisible: 4,
                    avatarSize: 40,
                    label: l10n.debug_display_teamDesign,
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'AvatarGroupControl (6 avatars, maxVisible: 4)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_avatarOverflow,
                  description: l10n.debug_display_avatarOverflowDesc,
                  child: AvatarGroupControl(
                    avatarUrls: const ['M', 'A', 'R', 'I', 'O', 'L'],
                    maxVisible: 4,
                    avatarSize: 36,
                    label: l10n.debug_display_teamDevelopment,
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'AvatarGroupControl (size variations)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_avatarSizes,
                  description: l10n.debug_display_avatarSizesDesc,
                  child: const Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      AvatarGroupControl(
                        avatarUrls: ['S', 'M', 'L'],
                        maxVisible: 3,
                        avatarSize: 32,
                        label: "Small (32px)",
                      ),
                      SizedBox(height: 16),
                      AvatarGroupControl(
                        avatarUrls: ['S', 'M', 'L'],
                        maxVisible: 3,
                        avatarSize: 40,
                        label: "Medium (40px)",
                      ),
                      SizedBox(height: 16),
                      AvatarGroupControl(
                        avatarUrls: ['S', 'M', 'L'],
                        maxVisible: 3,
                        avatarSize: 48,
                        label: "Large (48px)",
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 24),

          // EMPTY STATE SECTION
          ControlSection.children(
            title: l10n.debug_display_sectionEmpty,
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'EmptyStateControl (with action)',
                child: Container(
                  height: 300,
                  decoration: BoxDecoration(
                    color: cs.surfaceContainerLow,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                      color: cs.outlineVariant.withValues(alpha: 0.5),
                    ),
                  ),
                  child: EmptyStateControl(
                    icon: PhosphorIcons.tray(PhosphorIconsStyle.light),
                    title: l10n.debug_display_emptyTaskTitle,
                    message: l10n.debug_display_emptyTaskMessage,
                    actionLabel: l10n.debug_display_emptyTaskAction,
                    onAction: () {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                            content: Text(
                                'Action: ${l10n.debug_display_emptyTaskAction}')),
                      );
                    },
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'EmptyStateControl (without action)',
                child: Container(
                  height: 280,
                  decoration: BoxDecoration(
                    color: cs.surfaceContainerLow,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                      color: cs.outlineVariant.withValues(alpha: 0.5),
                    ),
                  ),
                  child: EmptyStateControl(
                    icon:
                        PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light),
                    title: l10n.debug_display_emptySearchTitle,
                    message: l10n.debug_display_emptySearchMessage,
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'EmptyStateControl (various icons)',
                child: Container(
                  height: 260,
                  decoration: BoxDecoration(
                    color: cs.surfaceContainerLow,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                      color: cs.outlineVariant.withValues(alpha: 0.5),
                    ),
                  ),
                  child: EmptyStateControl(
                    icon: PhosphorIcons.folderMinus(PhosphorIconsStyle.light),
                    title: l10n.debug_display_emptyFolderTitle,
                    message: l10n.debug_display_emptyFolderMessage,
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 24),

          // FILTER CHIP SECTION
          ControlSection.children(
            title: l10n.debug_display_sectionFilterChips,
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'FilterChipControl<String> (horizontal scroll)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_chipFilterLabel,
                  description: l10n.debug_display_chipFilterDesc,
                  child: BlocBuilder<DebugUiDisplayCubit, DebugUiDisplayState>(
                    builder: (context, state) {
                      return FilterChipControl<String>(
                        label: l10n.debug_display_filterTasks,
                        options: [
                          FilterOption(
                            label: l10n.debug_display_filterAllTasks,
                            value: 'all',
                            icon: PhosphorIcons.listChecks(
                                PhosphorIconsStyle.light),
                          ),
                          FilterOption(
                            label: l10n.debug_display_filterActive,
                            value: 'active',
                            icon: PhosphorIcons.checkCircle(
                                PhosphorIconsStyle.light),
                            color: cs.primary,
                          ),
                          FilterOption(
                            label: l10n.debug_display_statusCompleted,
                            value: 'completed',
                            icon:
                                PhosphorIcons.checks(PhosphorIconsStyle.light),
                            color: cs.tertiary,
                          ),
                          FilterOption(
                            label: l10n.debug_display_filterArchived,
                            value: 'archived',
                            icon:
                                PhosphorIcons.archive(PhosphorIconsStyle.light),
                            color: cs.outline,
                          ),
                        ],
                        selectedValue: state.selectedFilter,
                        onChanged: (value) => context
                            .read<DebugUiDisplayCubit>()
                            .setFilter(value),
                      );
                    },
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'FilterChipControl<String> (without icons)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_chipNoIconLabel,
                  description: l10n.debug_display_chipNoIconDesc,
                  child: BlocBuilder<DebugUiDisplayCubit, DebugUiDisplayState>(
                    builder: (context, state) {
                      return FilterChipControl<String>(
                        options: [
                          FilterOption(
                              label: l10n.debug_display_filterToday,
                              value: '24h'),
                          FilterOption(
                              label: l10n.debug_display_filterWeek,
                              value: '7gg'),
                          FilterOption(
                              label: l10n.debug_display_filterMonth,
                              value: '30gg'),
                        ],
                        selectedValue: state.selectedTimeRange,
                        onChanged: (value) => context
                            .read<DebugUiDisplayCubit>()
                            .setTimeRange(value),
                      );
                    },
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'FilterChipControl (disabled state)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_chipDisabledLabel,
                  description: l10n.debug_display_chipDisabledDesc,
                  child: const FilterChipControl<String>(
                    options: [
                      FilterOption(label: 'Option 1', value: '1'),
                      FilterOption(label: 'Option 2', value: '2'),
                      FilterOption(label: 'Option 3', value: '3'),
                    ],
                    selectedValue: '2',
                    onChanged: null,
                    isEnabled: false,
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 24),

          // ACTION CHIP SECTION
          ControlSection.children(
            title: l10n.debug_display_sectionActionChips,
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'ActionChipsControl (outline)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_actionOutlineLabel,
                  description: l10n.debug_display_actionOutlineDesc,
                  child: ActionChipsControl(
                    actions: [
                      ActionChipControl(
                        label: l10n.debug_display_actionSort,
                        icon: PhosphorIcons.sortAscending(
                            PhosphorIconsStyle.light),
                        color: cs.primary,
                        onTap: () {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                                content: Text(l10n.debug_display_actionSort)),
                          );
                        },
                      ),
                      ActionChipControl(
                        label: l10n.debug_display_actionFilter,
                        icon: PhosphorIcons.funnel(PhosphorIconsStyle.light),
                        color: cs.tertiary,
                        onTap: () {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                                content: Text(l10n.debug_display_actionFilter)),
                          );
                        },
                      ),
                      ActionChipControl(
                        label: l10n.debug_display_actionExport,
                        icon: PhosphorIcons.export(PhosphorIconsStyle.light),
                        color: cs.primaryContainer,
                        onTap: () {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                                content: Text(l10n.debug_display_actionExport)),
                          );
                        },
                      ),
                      ActionChipControl(
                        label: l10n.debug_display_actionDelete,
                        icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
                        color: cs.error,
                        onTap: () {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                                content: Text(l10n.debug_display_actionDelete)),
                          );
                        },
                      ),
                    ],
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'ActionChipsControl (filled)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: l10n.debug_display_actionFilledLabel,
                  description: l10n.debug_display_actionFilledDesc,
                  child: ActionChipsControl(
                    filled: true,
                    actions: [
                      ActionChipControl(
                        label: l10n.debug_display_actionSave,
                        icon: PhosphorIcons.downloadSimple(
                            PhosphorIconsStyle.light),
                        color: cs.tertiary,
                        onTap: () {},
                      ),
                      ActionChipControl(
                        label: l10n.debug_display_actionShare,
                        icon: PhosphorIcons.shareNetwork(
                            PhosphorIconsStyle.light),
                        color: cs.primary,
                        onTap: () {},
                      ),
                      ActionChipControl(
                        label: l10n.debug_display_actionDelete,
                        icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
                        color: cs.error,
                        onTap: () {},
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 24),

          // STANDARD SELECTOR SECTION
          ControlSection.children(
            title: 'STANDARD SELECTORS',
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'StandardSelector (single selection)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: 'Single Selection',
                  description: 'Selectable buttons with icons',
                  child: BlocBuilder<DebugUiDisplayCubit, DebugUiDisplayState>(
                    builder: (context, state) {
                      return Row(
                        children: [
                          Expanded(
                            child: StandardSelector(
                              label: 'Newest',
                              icon: PhosphorIcons.arrowDown(
                                  PhosphorIconsStyle.light),
                              color: cs.primary,
                              isSelected: state.selectedSort == 'newest',
                              onTap: () => context
                                  .read<DebugUiDisplayCubit>()
                                  .setSort('newest'),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: StandardSelector(
                              label: 'Oldest',
                              icon: PhosphorIcons.arrowUp(
                                  PhosphorIconsStyle.light),
                              color: cs.primary,
                              isSelected: state.selectedSort == 'oldest',
                              onTap: () => context
                                  .read<DebugUiDisplayCubit>()
                                  .setSort('oldest'),
                            ),
                          ),
                        ],
                      );
                    },
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'StandardSelector (grid layout)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: 'Grid Layout with Status',
                  description: 'Multiple options in a grid',
                  child: BlocBuilder<DebugUiDisplayCubit, DebugUiDisplayState>(
                    builder: (context, state) {
                      return Column(
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: StandardSelector(
                                  label: 'Pending',
                                  icon: PhosphorIcons.clock(
                                      PhosphorIconsStyle.light),
                                  color: cs.primaryContainer,
                                  isSelected: state.selectedStatus == 'pending',
                                  onTap: () => context
                                      .read<DebugUiDisplayCubit>()
                                      .setStatus('pending'),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: StandardSelector(
                                  label: 'Approved',
                                  icon: PhosphorIcons.checkCircle(
                                      PhosphorIconsStyle.light),
                                  color: cs.tertiary,
                                  isSelected:
                                      state.selectedStatus == 'approved',
                                  onTap: () => context
                                      .read<DebugUiDisplayCubit>()
                                      .setStatus('approved'),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Row(
                            children: [
                              Expanded(
                                child: StandardSelector(
                                  label: 'Rejected',
                                  icon:
                                      PhosphorIcons.x(PhosphorIconsStyle.light),
                                  color: cs.error,
                                  isSelected:
                                      state.selectedStatus == 'rejected',
                                  onTap: () => context
                                      .read<DebugUiDisplayCubit>()
                                      .setStatus('rejected'),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: StandardSelector(
                                  label: 'All',
                                  icon: PhosphorIcons.funnel(
                                      PhosphorIconsStyle.light),
                                  color: cs.outline,
                                  isSelected: state.selectedStatus == 'all',
                                  onTap: () => context
                                      .read<DebugUiDisplayCubit>()
                                      .setStatus('all'),
                                ),
                              ),
                            ],
                          ),
                        ],
                      );
                    },
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'StandardSelector (custom colors)',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: 'Custom Colors',
                  description: 'Different color schemes',
                  child: Column(
                    children: [
                      StandardSelector(
                        label: 'Primary Color',
                        icon: PhosphorIcons.star(PhosphorIconsStyle.light),
                        color: cs.primary,
                        isSelected: true,
                        onTap: () {},
                      ),
                      const SizedBox(height: 12),
                      StandardSelector(
                        label: 'Tertiary Color',
                        icon:
                            PhosphorIcons.checkCircle(PhosphorIconsStyle.light),
                        color: cs.tertiary,
                        isSelected: true,
                        onTap: () {},
                      ),
                      const SizedBox(height: 12),
                      StandardSelector(
                        label: 'Error Color',
                        icon: PhosphorIcons.warningCircle(
                            PhosphorIconsStyle.light),
                        color: cs.error,
                        isSelected: true,
                        onTap: () {},
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 24),

          // TIMELINE SECTION
          ControlSection.children(
            title: l10n.debug_display_sectionTimeline,
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'TimelineSectionControl',
                child: Container(
                  decoration: BoxDecoration(
                    color: cs.surfaceContainerLow,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                      color: cs.outlineVariant.withValues(alpha: 0.5),
                    ),
                  ),
                  child: Column(
                    children: [
                      TimelineSectionControl(
                        timeSlot: '09:00 AM',
                        indicatorColor: cs.primary,
                        showDot: true,
                        child: _buildTimelineEvent(
                          tt,
                          cs,
                          l10n.debug_display_timelineStandup,
                          '09:00 - 09:30',
                          cs.primary,
                        ),
                      ),
                      TimelineSectionControl(
                        timeSlot: '10:00 AM',
                        indicatorColor: cs.tertiary,
                        showDot: true,
                        child: _buildTimelineEvent(
                          tt,
                          cs,
                          l10n.debug_display_timelineReview,
                          '10:00 - 11:00',
                          cs.tertiary,
                        ),
                      ),
                      TimelineSectionControl(
                        timeSlot: '02:00 PM',
                        indicatorColor: cs.error,
                        showDot: true,
                        child: _buildTimelineEvent(
                          tt,
                          cs,
                          l10n.debug_display_timelineMeeting,
                          '14:00 - 15:30',
                          cs.error,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 24),

          // COMBINED EXAMPLE SECTION
          ControlSection.children(
            title: l10n.debug_display_sectionCombined,
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'Project Card (Combined components)',
                child: _buildProjectCard(tt, cs, l10n),
              ),
            ],
          ),

          const SizedBox(height: 24),

          // ACTIVITIES COMPONENTS SECTION
          ControlSection.children(
            title: 'ACTIVITIES COMPONENTS',
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'KanbanHeaderControl',
                child: Column(
                  children: [
                    KanbanHeaderControl(
                      title: 'To Do',
                      count: 12,
                      color: cs.primary,
                    ),
                    const SizedBox(height: 8),
                    KanbanHeaderControl(
                      title: 'In Progress',
                      count: 5,
                      color: cs.tertiary,
                    ),
                    const SizedBox(height: 8),
                    KanbanHeaderControl(
                      title: 'Done',
                      count: 28,
                      color: cs.secondary,
                    ),
                  ],
                ),
              ),
              const ClassLabelWidget(
                className: 'TaskCardControl',
                child: TaskCardControl(
                  title: 'Design System Update',
                  description:
                      'Update color palette and typography to match new brand guidelines.',
                  dateLabel: 'Oct 24, 2025',
                  assigneeAvatarUrls: const ['A', 'B'],
                  progress: 0.75,
                  progressLabel: '75%',
                  statusLabel: 'In Progress',
                  statusColor: Colors.blue,
                ),
              ),
            ],
          ),
          const SizedBox(height: 24),
          // ACTIVITY WIDGETS (NEW)
          ControlSection.children(
            title: 'ACTIVITY WIDGETS (NEW)',
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'MonthlyCalendarControl',
                child: MonthlyCalendarControl(
                  selectedDate: DateTime.now(),
                  highlightedDates: [
                    DateTime.now().subtract(const Duration(days: 2)),
                    DateTime.now().add(const Duration(days: 3)),
                  ],
                  onDateSelected: (date) {},
                ),
              ),
              ClassLabelWidget(
                className: 'HorizontalDateSelectorControl',
                child: HorizontalDateSelectorControl(
                  selectedDate: DateTime.now(),
                  onDateSelected: (date) {},
                ),
              ),
              ClassLabelWidget(
                className: 'PillSwitchControl',
                child: PillSwitchControl(
                  tabs: const ['Daily Task', 'Important Dates'],
                  selectedIndex: 0,
                  onTabSelected: (index) {},
                ),
              ),
              const ClassLabelWidget(
                className: 'TimelineDailyScheduleControl',
                child: TimelineDailyScheduleControl(
                  startHour: 9,
                  endHour: 12,
                  events: [
                    TimelineDailyScheduleEvent(
                      title: 'Deep Work',
                      startHour: 9,
                      durationHours: 2,
                      color: Colors.blue,
                    ),
                    TimelineDailyScheduleEvent(
                      title: 'Meeting',
                      startHour: 11,
                      durationHours: 1,
                      color: Colors.orange,
                    ),
                  ],
                ),
              ),
              ClassLabelWidget(
                className: 'BottomBarControl',
                child: BottomBarControl(
                  onFilterTap: () {},
                  onShareTap: () {},
                  onAddTap: () {},
                ),
              ),
              ClassLabelWidget(
                className: 'BottomActionBarControl',
                child: BottomActionBarControl(
                  actions: [
                    IconButton(icon: const Icon(Icons.menu), onPressed: () {}),
                  ],
                  onMainActionTap: () {},
                ),
              ),
              const ClassLabelWidget(
                className: 'HeaderControl',
                child: HeaderControl(
                  greeting: 'Good Morning',
                  userName: 'Alex',
                  avatarUrl: 'https://picsum.photos/100',
                ),
              ),
              ClassLabelWidget(
                className: 'DetailButtonControl',
                child: DetailButtonControl(
                  label: 'Join Meeting',
                  detail: 'Starts in 5m',
                  onPressed: () {},
                  variant: ButtonVariant.filled,
                ),
              ),
            ],
          ),
          const SizedBox(height: 24),

          // DIALOGS & ERROR HANDLING
          ControlSection.children(
            title: 'DIALOGS & ERROR HANDLING',
            titleStyle: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.primary,
            ),
            itemSpacing: 12,
            children: [
              ClassLabelWidget(
                className: 'ControlDialog.showError',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: 'Error Dialog',
                  description: 'Standard error dialog for critical issues',
                  child: ControlButton(
                    label: 'Show Error Dialog',
                    onPressed: () {
                      ControlDialog.showError(
                        context,
                        message:
                            'This is a sample error message to demonstrate the error dialog.',
                      );
                    },
                  ),
                ),
              ),
              ClassLabelWidget(
                className: 'ControlDialog.showConfirmation',
                child: _buildDisplayCard(
                  tt,
                  cs,
                  label: 'Confirmation Dialog',
                  description: 'Dialog for confirming actions',
                  child: ControlButton(
                    label: 'Show Confirmation',
                    onPressed: () async {
                      final result = await ControlDialog.showConfirmation(
                        context,
                        title: 'Confirmation',
                        message: 'Are you sure you want to proceed?',
                      );
                      if (context.mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text('Result: $result')),
                        );
                      }
                    },
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildDisplayCard(
    TextTheme tt,
    ColorScheme cs, {
    required String label,
    required String description,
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
          Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: cs.primaryContainer,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  PhosphorIcons.table(PhosphorIconsStyle.light),
                  size: 22,
                  color: cs.onPrimaryContainer,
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
                    const SizedBox(height: 4),
                    Text(
                      description,
                      style: tt.bodySmall?.copyWith(
                        color: cs.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: cs.surfaceContainerLow,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: cs.shadow.withValues(alpha: 0.1),
                width: 1,
              ),
            ),
            child: child,
          ),
        ],
      ),
    );
  }

  Widget _buildTimelineEvent(
    TextTheme tt,
    ColorScheme cs,
    String title,
    String time,
    Color color,
  ) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: color.withValues(alpha: 0.2),
        ),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: tt.bodyMedium?.copyWith(
                    fontWeight: FontWeight.w600,
                    color: cs.onSurface,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  time,
                  style: tt.labelSmall?.copyWith(
                    color: cs.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProjectCard(TextTheme tt, ColorScheme cs, dynamic l10n) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: cs.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: cs.outlineVariant),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: cs.primaryContainer,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(
                  PhosphorIcons.folder(PhosphorIconsStyle.light),
                  color: cs.primary,
                  size: 20,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Website Redesign',
                      style:
                          tt.titleMedium?.copyWith(fontWeight: FontWeight.w600),
                    ),
                    Text(
                      'Due in 3 days',
                      style: tt.labelSmall?.copyWith(color: cs.error),
                    ),
                  ],
                ),
              ),
              StatusBadgeControl(
                status: 'Active',
                variant: BadgeVariant.filled,
                customColor: cs.primary,
              ),
            ],
          ),
          const SizedBox(height: 16),
          LinearProgressIndicator(
            value: 0.7,
            backgroundColor: cs.surfaceContainerHighest,
            color: cs.primary,
            borderRadius: BorderRadius.circular(4),
          ),
          const SizedBox(height: 16),
          const Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              AvatarGroupControl(
                avatarUrls: ['A', 'B', 'C'],
                maxVisible: 3,
                avatarSize: 24,
              ),
              // We could add more stats here
            ],
          ),
        ],
      ),
    );
  }
}

