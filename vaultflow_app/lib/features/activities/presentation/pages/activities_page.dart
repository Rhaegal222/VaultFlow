import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/common/widgets/controls/display/activity/horizontal_date_selector_control.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_filter.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';
import 'package:vaultflow_app/features/activities/domain/enums/activity_sort.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_bootstrap/activities_bootstrap_cubit.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_bootstrap/activities_bootstrap_state.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_cubit.dart';
import 'package:vaultflow_app/features/activities/presentation/cubit/activities_state.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/activities_filter_sheet.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/activity_card.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_activity_details_sheet.dart';
import 'package:vaultflow_app/features/activities/presentation/utils/activity_grouping.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';

class ActivitiesPage extends StatelessWidget {
  const ActivitiesPage({super.key});

  @override
  Widget build(BuildContext context) {
    // Get current user's employee ID for initial "Le Mie Attività" filter
    final authRepository = GetIt.I<AuthRepository>();
    final currentUser = authRepository.currentUser;
    final employeeId = currentUser?.dipendente?.id;

    return MultiBlocProvider(
      providers: [
        BlocProvider(
          create: (context) {
            final today = DateTime.now();
            return GetIt.I<ActivitiesCubit>()
              ..loadActivities(
                filter: ActivitiesFilter(
                  from: today,
                  to: today,
                  sort: ActivitySort.oldest,
                  ignoreDate: true,
                  dipendenteId:
                      employeeId, // Filter for current user's activities
                ),
              );
          },
        ),
        BlocProvider(
          create: (context) =>
              GetIt.I<ActivitiesBootstrapCubit>()..loadBootstrap(),
        ),
      ],
      child: const _ActivitiesView(),
    );
  }
}

class _ActivitiesView extends StatefulWidget {
  const _ActivitiesView();

  @override
  State<_ActivitiesView> createState() => _ActivitiesViewState();
}

class _ActivitiesViewState extends State<_ActivitiesView> {
  final ScrollController _scrollController = ScrollController();
  int _selectedTabIndex =
      0; // 0 = Le Mie Attività (daily), 1 = Tutte le Attività (list)
  DateTime _selectedDate = DateTime.now();
  bool _showDateSelector = false;

  // Sticky Header State
  final GlobalKey _headerKey = GlobalKey();
  final Map<String, GlobalKey> _timeSlotKeys = {};
  final Map<String, Color> _timeSlotColors = {}; // Track colors
  String? _stickyTimeSlot;
  Color _stickyIndicatorColor = Colors.transparent; // Track sticky color
  double _stickyLabelTranslateY = 0.0;
  List<String> _orderedTimeSlots = [];

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!mounted) return;

    // Simplified Requirement: If header is visible, don't show sticky time.
    if (_headerKey.currentContext != null) {
      if (_stickyTimeSlot != null) {
        setState(() {
          _stickyTimeSlot = null;
          _stickyIndicatorColor = Colors.transparent;
          _stickyLabelTranslateY = 0.0;
        });
      }
      return;
    }

    String? foundStickyTime;
    Color foundStickyColor = Colors.transparent;
    double translateY = 0.0;

    // Dynamic Threshold: Account for Collapsing AppBar
    // Starts at padding.top + kToolbarHeight (App Bar Visible)
    // Collapses to padding.top (App Bar Collapsed)
    final double padding = MediaQuery.of(context).padding.top;
    final double offset =
        _scrollController.hasClients ? _scrollController.offset : 0.0;
    // Assuming Standard AppBar Height ~ 56.0
    final double appBarBottom = (padding + kToolbarHeight - offset)
        .clamp(padding, padding + kToolbarHeight);

    final double topOffsetThreshold = appBarBottom;
    const double headerHeight = 30.0; // Approx height of TimelineGroupHeader

    for (int i = 0; i < _orderedTimeSlots.length; i++) {
      final timeSlot = _orderedTimeSlots[i];
      final key = _timeSlotKeys[timeSlot];

      if (key?.currentContext == null) continue;

      final RenderBox box =
          key!.currentContext!.findRenderObject() as RenderBox;
      final RenderBox? stackBox = context.findRenderObject() as RenderBox?;

      if (stackBox == null) continue;

      // Calculate offset relevant to the Page/Stack
      final Offset itemOffset =
          box.localToGlobal(Offset.zero, ancestor: stackBox);
      final double top = itemOffset.dy;
      final double bottom = top + box.size.height;

      // If the group is covering the sticky line (top < threshold < bottom)
      if (bottom > topOffsetThreshold) {
        if (top < topOffsetThreshold) {
          foundStickyTime = timeSlot;
          foundStickyColor = _timeSlotColors[timeSlot] ??
              Theme.of(context).colorScheme.primary;

          // Push up logic
          if (bottom < topOffsetThreshold + headerHeight) {
            translateY = bottom - (topOffsetThreshold + headerHeight);
          }
          break;
        }
      }
    }

    if (foundStickyTime != _stickyTimeSlot ||
        translateY != _stickyLabelTranslateY ||
        foundStickyColor != _stickyIndicatorColor) {
      setState(() {
        _stickyTimeSlot = foundStickyTime;
        _stickyIndicatorColor = foundStickyColor;
        _stickyLabelTranslateY = translateY;
      });
    }
  }

  void _applyMyActivitiesFilter(BuildContext context, bool showMine) {
    final cubit = context.read<ActivitiesCubit>();

    if (showMine) {
      // Get current user's employee ID from AuthRepository
      final authRepository = GetIt.I<AuthRepository>();
      final currentUser = authRepository.currentUser;
      final employeeId = currentUser?.dipendente?.id;

      // Le Mie Attività: daily view + filter for activities where I'm responsible or in team
      cubit.updateFilter(ActivitiesFilter(
        from: _selectedDate,
        to: _selectedDate,
        sort: ActivitySort.oldest,
        ignoreDate: true,
        dipendenteId:
            employeeId, // Uses new backend scope for responsible OR team
      ));
    } else {
      // Tutte le Attività: list view, no filter
      cubit.updateFilter(const ActivitiesFilter(
        sort: ActivitySort.newest,
      ));
    }
  }

  Future<void> _showFilters(BuildContext context) async {
    final bootstrapState = context.read<ActivitiesBootstrapCubit>().state;
    final activitiesCubit = context.read<ActivitiesCubit>();

    if (bootstrapState is ActivitiesBootstrapLoaded) {
      await ActivitiesFilterSheet.show(
          context: context,
          filter: activitiesCubit.currentFilter,
          bootstrap: bootstrapState.data,
          isDailyView: _selectedTabIndex == 0,
          onDateSelected: (date) {
            // Update selected date and reload activities for that date
            setState(() {
              _selectedDate = date;
            });
            activitiesCubit.updateFilter(
              activitiesCubit.currentFilter.copyWith(
                from: date,
                to: date,
                sort: ActivitySort.oldest,
                ignoreDate: true,
              ),
            );
          },
          onFilterChanged: (newFilter) {
            if (_selectedTabIndex == 0) {
              activitiesCubit.updateFilter(
                  newFilter.copyWith(from: _selectedDate, to: _selectedDate));
            } else {
              activitiesCubit.updateFilter(newFilter);
            }
          },
          onReset: () {
            if (_selectedTabIndex == 0) {
              activitiesCubit.updateFilter(ActivitiesFilter(
                  from: _selectedDate,
                  to: _selectedDate,
                  sort: ActivitySort.oldest,
                  ignoreDate: true));
            } else {
              activitiesCubit.updateFilter(const ActivitiesFilter());
            }
          });
    } else {
      if (bootstrapState is! ActivitiesBootstrapLoading) {
        context.read<ActivitiesBootstrapCubit>().loadBootstrap();
      }

      final bootstrapCubit = context.read<ActivitiesBootstrapCubit>();

      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (dialogCtx) {
          return BlocProvider.value(
            value: bootstrapCubit,
            child: BlocListener<ActivitiesBootstrapCubit,
                ActivitiesBootstrapState>(
              listener: (context, state) {
                if (state is ActivitiesBootstrapLoaded) {
                  Navigator.pop(context);
                  Future.delayed(const Duration(milliseconds: 100), () {
                    if (mounted) _showFilters(this.context);
                  });
                } else if (state is ActivitiesBootstrapFailure) {
                  Navigator.pop(context);
                  ControlDialog.showError(
                    this.context,
                    message: this.context.l10n.activities_errorLoading,
                  );
                }
              },
              child: const Center(
                child: CircularProgressIndicator(),
              ),
            ),
          );
        },
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return BlocConsumer<ActivitiesCubit, ActivitiesState>(
      listenWhen: (previous, current) => current is ActivitiesError,
      listener: (context, state) {
        if (state is ActivitiesError) {
          ControlDialog.showError(
            context,
            message: state.message,
          );
        }
      },
      builder: (context, state) {
        final hasActiveFilters = context.select(
            (ActivitiesCubit cubit) => cubit.currentFilter.hasActiveFilters);

        List<List<Widget>> groups = [];
        List<List<Widget>> footer = [];
        final bool isLoading = state is ActivitiesLoading;

        // Reset tracking list for sticky headers
        _orderedTimeSlots = [];

        if (state is ActivitiesLoaded) {
          final activities = state.activities;

          if (activities.isEmpty && !isLoading) {
            groups = [
              [
                EmptyStateControl(
                  title: context.l10n.activities_noActivitiesTitle,
                  message: context.l10n.activities_noActivitiesMessage,
                  icon: PhosphorIcons.calendarX(PhosphorIconsStyle.duotone),
                )
              ]
            ];
          } else {
            if (_selectedTabIndex == 0) {
              // Daily View
              final filtered = activities;

              // Inline Grouping by Time (HH:mm)
              final grouped = <String, List<Activity>>{};
              for (var a in filtered) {
                final dt = a.planning?.start;
                if (dt == null) continue;
                final timeStr =
                    "${dt.hour.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')}";
                grouped.putIfAbsent(timeStr, () => []).add(a);
              }

              for (var entry in grouped.entries) {
                final timeLabel = entry.key;

                if (!_timeSlotKeys.containsKey(timeLabel)) {
                  _timeSlotKeys[timeLabel] = GlobalKey();
                }
                _orderedTimeSlots.add(timeLabel);

                final List<Widget> contentWidgets = [];
                for (var activity in entry.value) {
                  contentWidgets.add(ActivityCard(
                    activity: activity,
                    onTap: () =>
                        DailyActivityDetailsSheet.show(context, activity),
                  ));
                }

                // Simple indicator color (primary)
                final Color indicatorColor =
                    Theme.of(context).colorScheme.primary;
                // Keep it simple to avoid compilation errors on missing 'color' property
                _timeSlotColors[timeLabel] = indicatorColor;

                groups.add([
                  TimelineGroupControl(
                    key: _timeSlotKeys[timeLabel],
                    timeSlot: timeLabel,
                    indicatorColor: indicatorColor,
                    children: contentWidgets,
                  )
                ]);
              }
            } else {
              final groupedActivities = ActivityGrouping.groupByMonth(
                state.activities,
                state.filter.sort,
              );

              final sections = ControlSection.buildSections(
                titleHeader: '',
                groups: groupedActivities,
                itemBuilder: (context, activity) => ActivityCard(
                  activity: activity,
                  onTap: () =>
                      DailyActivityDetailsSheet.show(context, activity),
                ),
                showGroupCount: true,
                hideEmptyGroups: true,
              );

              groups = sections.map((section) => [section]).toList();
            }
          }

          if (state.hasMore) {
            footer = [
              [
                const Center(
                    child: Padding(
                  padding: EdgeInsets.all(16.0),
                  child: AnimatedDotsLoader(size: 10, spacing: 8),
                ))
              ]
            ];
          }
        }

        final headerWidgets = [
          [
            Container(
              key: _headerKey,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Center(
                    child: PillSwitchControl(
                      tabs: [
                        context.l10n.activities_viewMine, // "Le Mie Attività"
                        context.l10n.activities_viewAll, // "Tutte le Attività"
                      ],
                      selectedIndex: _selectedTabIndex,
                      onTabSelected: (index) {
                        setState(() {
                          _selectedTabIndex = index;
                        });
                        if (index == 0) {
                          // Le Mie Attività: daily view + filter for my activities
                          _applyMyActivitiesFilter(context, true);
                        } else {
                          // Tutte le Attività: list view, no filter
                          context.read<ActivitiesCubit>().updateFilter(
                                const ActivitiesFilter(
                                  sort: ActivitySort.newest,
                                ),
                              );
                        }
                      },
                    ),
                  ),
                  if (_selectedTabIndex == 0) ...[
                    const SizedBox(height: LayoutConstants.kTileSpacing),
                    HorizontalDateSelectorControl(
                      selectedDate: _selectedDate,
                      isExpanded: _showDateSelector,
                      onToggleExpand: () {
                        setState(() {
                          _showDateSelector = !_showDateSelector;
                        });
                      },
                      onDateSelected: (date) {
                        setState(() {
                          _selectedDate = date;
                        });
                        context.read<ActivitiesCubit>().updateFilter(context
                            .read<ActivitiesCubit>()
                            .currentFilter
                            .copyWith(
                                from: date,
                                to: date,
                                sort: ActivitySort.oldest,
                                ignoreDate: true));
                      },
                    ),
                  ]
                ],
              ),
            )
          ]
        ];

        // Check for 'hideBackButton' in route extra (from SmartMenuScaffold auto-redirect)
        final extra = GoRouterState.of(context).extra;
        final bool hideBackButton =
            extra is Map && extra['hideBackButton'] == true;

        return Stack(
          children: [
            TiledPageScaffold(
              title: context.l10n.activities_title,
              showBackButton: !hideBackButton,
              actions: [
                IconButtonSpec(
                  icon: FilterIcon.get(hasActiveFilters),
                  onPressed: () => _showFilters(context),
                  tooltip: context.l10n.activities_filterTooltip,
                ),
              ],
              showArrowUp: true,
              scrollController: _scrollController,
              onRefresh: () async {
                await context.read<ActivitiesCubit>().loadActivities(
                    filter: context.read<ActivitiesCubit>().currentFilter);
              },
              onLoadNextPage: () {
                context.read<ActivitiesCubit>().loadMoreActivities();
              },
              collapseHeaderOnScroll: true,
              header: headerWidgets,
              groups: groups,
              footer: footer,
            ),
            if (_selectedTabIndex == 0 && _stickyTimeSlot != null)
              AnimatedBuilder(
                animation: _scrollController,
                builder: (context, child) {
                  final double padding = MediaQuery.of(context).padding.top;
                  final double offset = _scrollController.hasClients
                      ? _scrollController.offset
                      : 0.0;
                  // Same logic as in _onScroll to keep position consistent
                  final double appBarBottom =
                      (padding + kToolbarHeight - offset)
                          .clamp(padding, padding + kToolbarHeight);

                  return Positioned(
                    top: appBarBottom + _stickyLabelTranslateY,
                    left: 16,
                    child: child!,
                  );
                },
                child: IgnorePointer(
                    child: TimelineGroupHeader(
                  timeSlot: _stickyTimeSlot!,
                  indicatorColor: _stickyIndicatorColor,
                  isSticky: true,
                )),
              ),
          ],
        );
      },
    );
  }
}

