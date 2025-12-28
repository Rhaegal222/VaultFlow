import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow/app/pages/app_page.dart';
import 'package:vaultflow/common/widgets/common_widgets.dart';
import 'package:vaultflow/common/widgets/controls/display/activity/horizontal_date_selector_control.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';
import 'package:vaultflow/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow/features/permissions/presentation/cubit/employee_permissions_cubit.dart';
import 'package:vaultflow/features/permissions/presentation/cubit/permission_action_cubit.dart';
import 'package:vaultflow/features/permissions/presentation/utils/permission_grouping.dart';
import 'package:vaultflow/features/permissions/presentation/widgets/employees_permission_detail_sheet.dart';
import 'package:vaultflow/features/permissions/presentation/widgets/employees_permission_request_card.dart';
import 'package:vaultflow/features/permissions/presentation/widgets/employees_permissions_filter_sheet.dart';
import 'package:vaultflow/features/permissions/domain/entities/permission.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow/core/notifications/reverb/reverb_channels.dart';
import 'package:vaultflow/core/notifications/reverb/reverb_client.dart';
import 'package:vaultflow/common/widgets/feedback/highlight_wrapper.dart';
import 'package:vaultflow/core/constants/app_permissions.dart';

class EmployeesPermissionsPage extends StatelessWidget {
  const EmployeesPermissionsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return MultiBlocProvider(
      providers: [
        BlocProvider(
          create: (_) => GetIt.I<EmployeePermissionsCubit>()..loadPermissions(),
        ),
        BlocProvider(
          create: (_) => GetIt.I<PermissionActionCubit>(),
        ),
      ],
      child: const _EmployeesPermissionsPageView(),
    );
  }
}

class _EmployeesPermissionsPageView extends StatefulWidget {
  const _EmployeesPermissionsPageView();

  @override
  State<_EmployeesPermissionsPageView> createState() =>
      _EmployeesPermissionsPageViewState();
}

class _EmployeesPermissionsPageViewState
    extends State<_EmployeesPermissionsPageView> {
  final ScrollController _scrollController = ScrollController();
  String? _subscribedChannel;
  final Set<int> _highlightedIds = {};
  bool _showDateSelector = false;

  @override
  void initState() {
    super.initState();
    _subscribeToReverbEvents();
  }

  @override
  void dispose() {
    _unsubscribeFromReverbEvents();
    _scrollController.dispose();
    super.dispose();
  }

  void _subscribeToReverbEvents() {
    final userProfileCubit = GetIt.I<UserProfileCubit>();
    final state = userProfileCubit.state;
    if (state is UserProfileLoaded) {
      final userId = state.user.id.toString();
      _subscribedChannel = 'users.$userId';
      final reverbClient = GetIt.I<ReverbClient>();
      reverbClient.listen(
        _subscribedChannel!,
        ReverbEvents.permissionRequested,
        _onPermissionRequested,
        isPrivate: true,
      );
    }
  }

  void _onPermissionRequested(dynamic data) {
    if (mounted) {
      if (data is Map<String, dynamic>) {
        final permissionId = _parseId(data['permission_id']);
        final planningId = _parseId(data['planning_id']);
        _pendingMatchRequest = data;
        if (permissionId != null || planningId != null) {
          setState(() {
            if (permissionId != null) _highlightedIds.add(permissionId);
            if (planningId != null) _highlightedIds.add(planningId);
          });
        }
      }
      context.read<EmployeePermissionsCubit>().loadPermissions();
    }
  }

  int? _parseId(dynamic value) {
    if (value == null) return null;
    if (value is int) return value;
    return int.tryParse(value.toString());
  }

  void _onHighlightComplete(int permissionId) {
    if (mounted) {
      setState(() {
        _highlightedIds.remove(permissionId);
      });
    }
  }

  void _unsubscribeFromReverbEvents() {
    if (_subscribedChannel != null) {
      final reverbClient = GetIt.I<ReverbClient>();
      reverbClient.leave(_subscribedChannel!);
    }
  }

  bool _hasActiveFilters(EmployeePermissionsState state) {
    final bool isDailyView =
        state.selectedView == EmployeePermissionsView.daily;

    return state.filterStatus != null ||
        (!isDailyView &&
            (state.filterFrom != null || state.filterTo != null)) ||
        (state.filterSearch != null && state.filterSearch!.isNotEmpty) ||
        (!isDailyView && state.filterShowPast) ||
        (state.selectedView != EmployeePermissionsView.pending &&
            state.filterOnlySubordinates);
  }

  Future<void> _handleApprove(Permission permission) async {
    final confirmed = await _showPermissionConfirmation(context, permission,
        isApproval: true);
    if (!confirmed || !mounted) return;
    final actionCubit = context.read<PermissionActionCubit>();
    await actionCubit.approvePermission(permission.id);
    if (!mounted) return;
    _checkActionState(actionCubit, context.l10n.permissions_approveSuccess);
  }

  Future<void> _handleReject(Permission permission) async {
    final confirmed = await _showPermissionConfirmation(context, permission,
        isApproval: false);
    if (!confirmed || !mounted) return;
    final actionCubit = context.read<PermissionActionCubit>();
    await actionCubit.rejectPermission(permission.id);
    if (!mounted) return;
    _checkActionState(actionCubit, context.l10n.permissions_rejectSuccess);
  }

  Future<void> _handleActionTap(Permission permission) async {
    if (!permission.isPending) return;

    final action = await ControlDialog.show<String>(
      context: context,
      title: context.l10n.permissions_selectActionTitle,
      child: Text(
        context.l10n.permissions_selectActionMessage(
          permission.userName ?? context.l10n.permissions_thisUser,
        ),
      ),
      actions: [
        DialogAction(
          label: context.l10n.permissions_approveAction,
          isPrimary: true,
          result: 'approve',
        ),
        DialogAction(
          label: context.l10n.permissions_rejectAction,
          isDestructive: true,
          result: 'reject',
        ),
        DialogAction(
          label: context.l10n.common_cancel,
        ),
      ],
    );

    if (action == 'approve') {
      await _handleApprove(permission);
    } else if (action == 'reject') {
      await _handleReject(permission);
    }
  }

  void _checkActionState(PermissionActionCubit cubit, String successMessage) {
    if (cubit.state is PermissionActionSuccess) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(successMessage)));
      context.read<EmployeePermissionsCubit>().loadPermissions();
    }
  }

  Future<bool> _showPermissionConfirmation(BuildContext context, Permission p,
      {required bool isApproval}) async {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final base =
        theme.textTheme.bodyMedium?.copyWith(color: cs.onSurfaceVariant);
    final strong =
        base?.copyWith(fontWeight: FontWeight.w600, color: cs.onSurface);
    final action = isApproval
        ? context.l10n.permissions_approvalActionName
        : context.l10n.permissions_rejectionActionName;

    return await ControlDialog.show<bool>(
          context: context,
          title: isApproval
              ? context.l10n.permissions_approveTitle
              : context.l10n.permissions_rejectTitle,
          child: RichText(
            text: TextSpan(children: [
              TextSpan(
                  text: context.l10n.permissions_confirmTitle(action),
                  style: base),
              TextSpan(
                  text: context.l10n.permissions_applicantLabel, style: strong),
              TextSpan(
                  text:
                      '${p.userName ?? context.l10n.permissions_userFallback(p.userId.toString())}\n',
                  style: base),
              TextSpan(text: context.l10n.permissions_typeLabel, style: strong),
              TextSpan(text: '${p.type.name.toUpperCase()}\n', style: base),
              if (p.isSubordinate == false) ...[
                TextSpan(text: '\n', style: base),
                TextSpan(
                    text: context.l10n.permissions_warningLabel,
                    style: strong?.copyWith(color: cs.error)),
                TextSpan(
                    text: context.l10n.permissions_subordinateWarning(
                        p.userName ?? context.l10n.permissions_thisUser),
                    style: base),
              ],
            ]),
          ),
          actions: [
            DialogAction(
              label: isApproval
                  ? context.l10n.permissions_approveAction
                  : context.l10n.permissions_rejectAction,
              isPrimary: true,
              isDestructive: !isApproval,
              result: true,
            ),
            DialogAction(
              label: context.l10n.common_cancel,
              result: false,
            ),
          ],
        ) ??
        false;
  }

  Future<void> _showFiltersSheet() async {
    final cubit = context.read<EmployeePermissionsCubit>();
    final state = cubit.state;
    final profileState = context.read<UserProfileCubit>().state;
    final bool canHandleSubordinates = profileState is UserProfileLoaded &&
        profileState.user.permissions
            .contains(AppPermissions.permessiDipendenti.supervisionare);

    await EmployeesPermissionsFilterSheet.show(
      context: context,
      hasActiveFilters: _hasActiveFilters(state),
      selectedFilter: state.filterStatus,
      search: state.filterSearch,
      showPast: state.filterShowPast,
      startDate: state.filterFrom,
      endDate: state.filterTo,
      sort: state.filterSort,
      onlySubordinates: state.filterOnlySubordinates,
      isPendingOnly: state.selectedView == EmployeePermissionsView.pending,
      isDailyView: state.selectedView == EmployeePermissionsView.daily,
      canHandleSubordinates: canHandleSubordinates,
      onShowPastChanged: cubit.setFilterShowPast,
      onOnlySubordinatesChanged: cubit.setFilterOnlySubordinates,
      onFilterChanged: cubit.setFilterStatus,
      onSearchChanged: cubit.setFilterSearch,
      onStartDateChanged: cubit.setFilterDateFrom,
      onEndDateChanged: cubit.setFilterDateTo,
      onSortChanged: cubit.setFilterSort,
      onReset: cubit.clearFilters,
    );
  }

  Map<String, dynamic>? _pendingMatchRequest;

  @override
  Widget build(BuildContext context) {
    return BlocListener<EmployeePermissionsCubit, EmployeePermissionsState>(
      listener: _checkForPendingHighlight,
      child: BlocBuilder<EmployeePermissionsCubit, EmployeePermissionsState>(
        builder: (context, state) {
          final cubit = context.read<EmployeePermissionsCubit>();
          final profileState = context.watch<UserProfileCubit>().state;
          final bool _canSupervise = profileState is UserProfileLoaded &&
              profileState.user.permissions
                  .contains(AppPermissions.permessiDipendenti.supervisionare);

          // Groups and Sections
          final bool isDailyView =
              state.selectedView == EmployeePermissionsView.daily;

          final itemWidgetBuilder =
              (BuildContext context, Permission permission) {
            final isHighlighted = _highlightedIds.contains(permission.id);
            return HighlightWrapper(
              isHighlighted: isHighlighted,
              onHighlightComplete: () => _onHighlightComplete(permission.id),
              child: EmployeesPermissionRequestCard(
                name: permission.userName ??
                    context.l10n.permissions_employeeNameFallback(
                        permission.userId.toString()),
                permission: permission,
                onApprove: () => _handleApprove(permission),
                onReject: () => _handleReject(permission),
                onTap: () => _handleActionTap(permission),
                onLongPress: () => _showPermissionDetails(permission),
              ),
            );
          };

          List<List<Widget>> finalLayout = [];

          if (isDailyView) {
            // Daily view: simple list, no sections
            finalLayout = [
              [for (final p in state.permissions) itemWidgetBuilder(context, p)]
            ];
          } else {
            // Pending or All view: monthly grouped sections
            final groups = PermissionGrouping.groupByMonth(
              state.permissions,
              state.filterSort,
            );

            final sections = ControlSection.buildSections(
              titleHeader: '',
              groups: groups,
              itemBuilder: itemWidgetBuilder,
              showGroupCount: true,
              hideEmptyGroups: true,
            );

            finalLayout = sections.map((s) => [s]).toList();
          }

          if (state.permissions.isEmpty && !state.isLoading) {
            finalLayout = [
              [
                EmptyStateControl(
                  icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                  title: context.l10n.permissions_employees_emptyTitle,
                  message: context.l10n.permissions_employees_emptyMessage,
                  fullPage: true,
                )
              ]
            ];
          }

          final headerWidgets = [
            [
              Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Center(
                    child: PillSwitchControl(
                      tabs: [
                        context.l10n.permissions_viewPending,
                        context.l10n.permissions_employees_viewDaily,
                        context.l10n.permissions_viewAll,
                      ],
                      selectedIndex: state.selectedView.index,
                      onTabSelected: (index) => cubit
                          .setTabView(EmployeePermissionsView.values[index]),
                    ),
                  ),
                  if (state.filterOnlySubordinates && _canSupervise) ...[
                    const SizedBox(height: LayoutConstants.kTileSpacing),
                    Center(
                      child: Text(
                        context
                            .l10n.permissions_employees_onlySubordinatesAlert,
                        textAlign: TextAlign.center,
                        style:
                            Theme.of(context).textTheme.labelMedium?.copyWith(
                                  color: Theme.of(context).colorScheme.error,
                                  fontStyle: FontStyle.italic,
                                ),
                      ),
                    ),
                  ],
                  if (state.selectedView == EmployeePermissionsView.daily) ...[
                    const SizedBox(height: LayoutConstants.kTileSpacing),
                    HorizontalDateSelectorControl(
                      selectedDate: state.filterFrom ?? DateTime.now(),
                      isExpanded: _showDateSelector,
                      onToggleExpand: () {
                        setState(() {
                          _showDateSelector = !_showDateSelector;
                        });
                      },
                      onDateSelected: (date) {
                        cubit.setFilterDate(date);
                      },
                    ),
                  ],
                ],
              ),
            ]
          ];

          return TiledPageScaffold(
            key: const ValueKey('employees_permissions_scaffold'),
            title: context.l10n.permissions_employeesTitle,
            scrollController: _scrollController,
            showArrowUp: true,
            loading: state.isLoading && state.permissions.isEmpty,
            actions: [
              IconButtonSpec(
                icon: FilterIcon.get(_hasActiveFilters(state)),
                onPressed: _showFiltersSheet,
                tooltip: context.l10n.permissions_filterTooltip,
              ),
            ],
            onRefresh: () async {
              cubit.loadPermissions();
            },
            onLoadNextPage: () {
              cubit.loadMorePermissions();
            },
            collapseHeaderOnScroll: true,
            header: headerWidgets,
            groups: finalLayout,
            footer: state.isLoadingMore
                ? [
                    [
                      const Center(
                          child: Padding(
                        padding: EdgeInsets.all(16.0),
                        child: AnimatedDotsLoader(size: 10, spacing: 8),
                      ))
                    ]
                  ]
                : [],
            errorListener: (scaffold) {
              return MultiBlocListener(
                listeners: [
                  BlocListener<EmployeePermissionsCubit,
                      EmployeePermissionsState>(
                    listenWhen: (previous, current) =>
                        current.errorMessage != null &&
                        current.errorMessage != previous.errorMessage,
                    listener: (context, state) {
                      if (state.errorMessage != null) {
                        String message = state.errorMessage!;
                        if (message == 'timestamp_error_noConnection') {
                          message = context.l10n.timestamp_error_noConnection;
                        } else if (message ==
                                'timestamp_error_connectionError' ||
                            message == 'Error loading permissions') {
                          message =
                              context.l10n.timestamp_error_connectionError;
                        } else if (message ==
                            'timestamp_error_offlineFallback') {
                          message =
                              context.l10n.timestamp_error_offlineFallback;
                        } else if (message == 'timestamp_error_generic') {
                          message = context.l10n.timestamp_error_generic;
                        }

                        ControlDialog.showError(context, message: message);
                      }
                    },
                  ),
                  BlocListener<PermissionActionCubit, PermissionActionState>(
                    listenWhen: (previous, current) =>
                        current is PermissionActionError,
                    listener: (context, state) {
                      if (state is PermissionActionError) {
                        ControlDialog.showError(context,
                            message: state.message);
                      }
                    },
                  ),
                ],
                child: scaffold,
              );
            },
          );
        },
      ),
    );
  }

  void _checkForPendingHighlight(
      BuildContext context, EmployeePermissionsState state) {
    if (_pendingMatchRequest != null &&
        !state.isLoading &&
        state.permissions.isNotEmpty) {
      final request = _pendingMatchRequest!;
      final employeeName = request['employee_name']?.toString().toLowerCase();
      final permissionType =
          request['permission_type']?.toString().toLowerCase();

      try {
        final match = state.permissions.firstWhere((p) {
          final nameMatch = p.userName?.toLowerCase() == employeeName ||
              (p.userName != null &&
                  employeeName != null &&
                  p.userName!.toLowerCase().contains(employeeName));
          final typeMatch = permissionType == null ||
              p.type.name.toLowerCase() == permissionType;
          return nameMatch && typeMatch;
        });

        setState(() {
          _highlightedIds.add(match.id);
          _pendingMatchRequest = null;
        });
      } catch (e) {
        _pendingMatchRequest = null;
      }
    }
  }

  void _showPermissionDetails(Permission permission) {
    EmployeesPermissionDetailSheet.show(
      context,
      permission: permission,
      onApprove: () => _handleApprove(permission),
      onReject: () => _handleReject(permission),
    );
  }
}
