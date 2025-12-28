import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow/common/widgets/controls/display/filter_icon.dart';
import 'package:vaultflow/common/widgets/feedback/highlight_wrapper.dart';
import 'package:vaultflow/app/pages/app_page.dart';
import 'package:vaultflow/app/routing/generated/routing_tree.g.dart';
import 'package:vaultflow/app/routing/navigation/navigation_service.dart';
import 'package:vaultflow/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow/common/widgets/containers/section.dart';
import 'package:vaultflow/common/widgets/theme/decorators/extensions/dynamic_decorator_extensions.dart';
import 'package:vaultflow/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow/core/notifications/reverb/reverb_channels.dart';
import 'package:vaultflow/core/notifications/reverb/reverb_client.dart';
import 'package:vaultflow/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow/features/permissions/presentation/cubit/my_permissions_cubit.dart';
import 'package:vaultflow/features/permissions/presentation/cubit/permission_action_cubit.dart';
import 'package:vaultflow/features/permissions/presentation/utils/permission_grouping.dart';
import 'package:vaultflow/features/permissions/presentation/widgets/permission_request_card.dart';
import 'package:vaultflow/features/permissions/presentation/widgets/permissions_filter_sheet.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';

class MyPermissionsPage extends StatelessWidget {
  const MyPermissionsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return MultiBlocProvider(
      providers: [
        BlocProvider(
          create: (_) => GetIt.I<MyPermissionsCubit>()..loadPermissions(),
        ),
        BlocProvider(
          create: (_) => GetIt.I<PermissionActionCubit>(),
        ),
      ],
      child: const _MyPermissionsPageView(),
    );
  }
}

class _MyPermissionsPageView extends StatefulWidget {
  const _MyPermissionsPageView();

  @override
  State<_MyPermissionsPageView> createState() => _MyPermissionsPageViewState();
}

class _MyPermissionsPageViewState extends State<_MyPermissionsPageView> {
  final ScrollController _scrollController = ScrollController();
  String? _subscribedChannel;

  /// IDs of permissions that were just updated via Reverb and should be highlighted
  final Set<int> _highlightedIds = {};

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

  /// Subscribe to Reverb events for real-time permission status updates
  void _subscribeToReverbEvents() {
    final userProfileCubit = GetIt.I<UserProfileCubit>();
    final state = userProfileCubit.state;

    if (state is UserProfileLoaded) {
      final userId = state.user.id.toString();
      _subscribedChannel = 'users.$userId';

      final reverbClient = GetIt.I<ReverbClient>();
      reverbClient.listen(
        _subscribedChannel!,
        ReverbEvents.permissionStatusChanged,
        _onPermissionStatusChanged,
        isPrivate: true,
      );
    }
  }

  /// Handle incoming permission status change event - refresh the list and highlight updated item
  void _onPermissionStatusChanged(dynamic data) {
    if (mounted) {
      // Extract permission ID from event data and add to highlighted set
      if (data is Map<String, dynamic> && data['permission_id'] != null) {
        final permissionId = data['permission_id'] is int
            ? data['permission_id'] as int
            : int.tryParse(data['permission_id'].toString());
        if (permissionId != null) {
          setState(() {
            _highlightedIds.add(permissionId);
          });
        }
      }
      context.read<MyPermissionsCubit>().loadPermissions();
    }
  }

  /// Remove permission ID from highlighted set after animation completes
  void _onHighlightComplete(int permissionId) {
    if (mounted) {
      setState(() {
        _highlightedIds.remove(permissionId);
      });
    }
  }

  /// Unsubscribe from Reverb events
  void _unsubscribeFromReverbEvents() {
    if (_subscribedChannel != null) {
      final reverbClient = GetIt.I<ReverbClient>();
      reverbClient.leave(_subscribedChannel!);
    }
  }

  bool _hasActiveFilters(MyPermissionsState state) {
    return state.filterStatus != null ||
        state.filterFrom != null ||
        state.filterTo != null ||
        state.filterShowPast;
  }

  Future<void> _showFiltersSheet() async {
    final cubit = context.read<MyPermissionsCubit>();
    final state = cubit.state;

    await PermissionsFilterSheet.show(
      context: context,
      hasActiveFilters: _hasActiveFilters(state),
      selectedFilter: state.filterStatus,
      showPast: state.filterShowPast,
      startDate: state.filterFrom,
      endDate: state.filterTo,
      sort: state.filterSort,
      onShowPastChanged: cubit.setFilterShowPast,
      onFilterChanged: cubit.setFilterStatus,
      onStartDateChanged: cubit.setFilterDateFrom,
      onEndDateChanged: cubit.setFilterDateTo,
      onSortChanged: cubit.setFilterSort,
      onReset: cubit.clearFilters,
    );
  }

  Future<bool> _handleUploadCertificate({
    required int permissionId,
    required String fileName,
    required String base64,
  }) async {
    final cubit = context.read<PermissionActionCubit>();

    // Trigger action
    cubit.uploadCertificate(
      permissionId: permissionId,
      fileName: fileName,
      base64: base64,
    );

    // Wait for result
    try {
      final state = await cubit.stream.firstWhere(
        (s) => s is PermissionActionSuccess || s is PermissionActionError,
      );

      if (state is PermissionActionSuccess) {
        // Refresh list to show updated status/attachment
        if (mounted) {
          context.read<MyPermissionsCubit>().loadPermissions();
        }
        return true;
      }
      return false;
    } catch (e) {
      return false;
    }
  }

  Widget _buildGroupedList(MyPermissionsState state) {
    final groups = PermissionGrouping.groupByMonth(
      state.permissions,
      state.filterSort,
    );

    final sections = ControlSection.buildSections(
      titleHeader: '',
      groups: groups,
      itemBuilder: (context, permission) {
        final isHighlighted = _highlightedIds.contains(permission.id);
        return HighlightWrapper(
          isHighlighted: isHighlighted,
          onHighlightComplete: () => _onHighlightComplete(permission.id),
          child: PermissionRequestCard(
            permission: permission,
            onUploadCertificate: _handleUploadCertificate,
          ),
        );
      },
      showGroupCount: true,
      hideEmptyGroups: true,
    );

    return ListView.builder(
      controller: _scrollController,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: sections.length + (state.isLoadingMore ? 1 : 0),
      itemBuilder: (context, index) {
        if (index >= sections.length) {
          return const Padding(
            padding: EdgeInsets.all(16.0),
            child: Center(child: CircularProgressIndicator()),
          );
        }
        return sections[index];
      },
    );
  }

  Widget _buildStyledButton(BuildContext context, IconData icon,
      VoidCallback onPressed, String tooltip) {
    final cs = Theme.of(context).colorScheme;
    // Small inline button matching app bar style
    final btn = SizedBox(
      width: 22,
      height: 22,
      child: IconButton(
        padding: EdgeInsets.zero,
        constraints: const BoxConstraints(),
        onPressed: onPressed,
        icon: Icon(icon, size: 14, color: cs.primary),
        tooltip: tooltip,
      ),
    );
    // Use the same decorator as app bar, constrained to inline size
    return SizedBox(
      width: 22,
      height: 22,
      child: Container(child: btn).applyCurrentDecorator(context),
    );
  }

  Widget _buildEmptyState(BuildContext context, MyPermissionsState state) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    if (_hasActiveFilters(state)) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32.0),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(PhosphorIcons.funnelX(PhosphorIconsStyle.light),
                  size: 64, color: cs.outline),
              const SizedBox(height: 16),
              Text(
                context.l10n.permissions_emptyStateFiltered,
                textAlign: TextAlign.center,
                style: theme.textTheme.titleMedium?.copyWith(
                  color: cs.onSurfaceVariant,
                ),
              ),
              const SizedBox(height: 24),
              TextButton(
                onPressed: context.read<MyPermissionsCubit>().clearFilters,
                child: Text(context.l10n.permissions_filterReset),
              ),
            ],
          ),
        ),
      );
    }

    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(32.0),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: cs.surfaceContainerHighest.withValues(alpha: 0.5),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: cs.outlineVariant),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(PhosphorIcons.info(PhosphorIconsStyle.fill),
                          size: 20, color: cs.primary),
                      const SizedBox(width: 8),
                      Text(
                        context.l10n.instructionsTitle,
                        style: theme.textTheme.labelLarge?.copyWith(
                          color: cs.primary,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text.rich(
                    TextSpan(
                      style: theme.textTheme.bodyMedium?.copyWith(
                        color: cs.onSurfaceVariant,
                        height: 1.5,
                      ),
                      children: [
                        TextSpan(
                            text:
                                context.l10n.permissions_emptyStateInstrStep1),
                        WidgetSpan(
                          alignment: PlaceholderAlignment.middle,
                          baseline: TextBaseline.alphabetic,
                          child: Padding(
                            padding:
                                const EdgeInsets.symmetric(horizontal: 2.0),
                            child: _buildStyledButton(
                              context,
                              PhosphorIcons.calendarPlus(
                                  PhosphorIconsStyle.light),
                              () async {
                                final result = await NavigationService.I
                                    .pushSafe<bool>(Routes
                                        .profilePersonalPermissionsPermissionsRequest);
                                if (result == true && context.mounted) {
                                  context
                                      .read<MyPermissionsCubit>()
                                      .loadPermissions();
                                }
                              },
                              context.l10n.permissions_newRequestTooltip,
                            ),
                          ),
                        ),
                        TextSpan(
                            text:
                                context.l10n.permissions_emptyStateInstrStep2),
                        WidgetSpan(
                          alignment: PlaceholderAlignment.middle,
                          baseline: TextBaseline.alphabetic,
                          child: Padding(
                            padding:
                                const EdgeInsets.symmetric(horizontal: 2.0),
                            child: _buildStyledButton(
                              context,
                              PhosphorIcons.funnel(PhosphorIconsStyle.light),
                              _showFiltersSheet,
                              context.l10n.permissions_filterTooltip,
                            ),
                          ),
                        ),
                        TextSpan(
                            text:
                                context.l10n.permissions_emptyStateInstrStep3),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<MyPermissionsCubit, MyPermissionsState>(
      builder: (context, state) {
        return PageScaffold(
          title: context.l10n.permissions_myTitle,
          scrollController: _scrollController,
          showArrowUp: true,
          actions: [
            IconButtonSpec(
              icon: FilterIcon.get(_hasActiveFilters(state)),
              onPressed: _showFiltersSheet,
              tooltip: context.l10n.permissions_filterTooltip,
            ),
            IconButtonSpec(
              icon: PhosphorIcons.calendarPlus(PhosphorIconsStyle.light),
              onPressed: () async {
                final result = await NavigationService.I.pushSafe<bool>(
                    Routes.profilePersonalPermissionsPermissionsRequest);
                if (result == true && context.mounted) {
                  context.read<MyPermissionsCubit>().loadPermissions();
                }
              },
              tooltip: context.l10n.permissions_newRequestTooltip,
            ),
          ],
          errorListener: (scaffold) {
            return MultiBlocListener(
              listeners: [
                BlocListener<MyPermissionsCubit, MyPermissionsState>(
                  listenWhen: (previous, current) =>
                      current.errorMessage != null &&
                      current.errorMessage != previous.errorMessage,
                  listener: (context, state) {
                    if (state.errorMessage != null) {
                      ControlDialog.showError(
                        context,
                        message: state.errorMessage!,
                      );
                    }
                  },
                ),
                BlocListener<PermissionActionCubit, PermissionActionState>(
                  listenWhen: (previous, current) =>
                      current is PermissionActionError,
                  listener: (context, state) {
                    if (state is PermissionActionError) {
                      ControlDialog.showError(
                        context,
                        message: state.message,
                      );
                    }
                  },
                ),
              ],
              child: scaffold,
            );
          },
          onRefresh: () async {
            context.read<MyPermissionsCubit>().loadPermissions();
          },
          onLoadNextPage: () {
            context.read<MyPermissionsCubit>().loadMorePermissions();
          },
          body: state.isLoading && state.permissions.isEmpty
              ? const Center(child: CircularProgressIndicator())
              : state.permissions.isEmpty
                  ? _buildEmptyState(context, state)
                  : _buildGroupedList(state),
        );
      },
    );
  }
}
