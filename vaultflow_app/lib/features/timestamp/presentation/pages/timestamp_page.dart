import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/common/widgets/layouts/tiled_body.dart';
import 'package:vaultflow_app/features/dashboard/presentation/cubit/dashboard_cubit.dart';
import 'package:vaultflow_app/features/dashboard/presentation/cubit/dashboard_state.dart';
import 'package:vaultflow_app/features/dashboard/presentation/widgets/greeting_widget.dart';
import 'package:vaultflow_app/features/dashboard/presentation/widgets/presence_card.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/logic/timestamp_error_handler.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/timestamp_feature_widget.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/get_current_user_usecase.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class TimestampPage extends StatelessWidget {
  const TimestampPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DashboardCubit>(
      create: (_) => GetIt.I<DashboardCubit>()..loadDashboard(),
      child: const TimestampView(),
    );
  }
}

class TimestampView extends StatefulWidget {
  const TimestampView({super.key});

  @override
  State<TimestampView> createState() => _TimestampViewState();
}

class _TimestampViewState extends State<TimestampView> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _initData();
    });
  }

  Future<void> _initData({bool force = false}) async {
    // Check if we're in offline mode
    final isOfflineRoute =
        GoRouterState.of(context).uri.toString().contains('timestamp-offline');

    // Trigger DashboardCubit reload if needed, but mostly we reload dependencies
    context.read<DashboardCubit>().loadDashboard();
    // Pass forceOffline flag to load from cache when offline
    await _initUser(force: force, forceOffline: isOfflineRoute);
  }

  Future<void> _initUser({
    bool force = false,
    bool forceOffline = false,
  }) async {
    final userProfileCubit = context.read<UserProfileCubit>();
    // Skip if already loaded and not forcing refresh
    if (userProfileCubit.state is UserProfileLoaded && !force) return;
    // Load with forceOffline flag to use cache when offline
    await userProfileCubit.loadUserProfile(forceOffline: forceOffline);
  }

  Future<void> _onRefresh() async {
    final isOfflineRoute =
        GoRouterState.of(context).uri.toString().contains('timestamp-offline');

    if (isOfflineRoute) {
      // 1. Attempt to "ping" the server by fetching the current user
      // We use GetCurrentUserUseCase directly to avoid clearing the UserProfileCubit state on failure
      final getCurrentUserUseCase = GetIt.I<GetCurrentUserUseCase>();
      final result =
          await getCurrentUserUseCase(GetCurrentUserParams(forceRefresh: true));

      if (result.isRight()) {
        // 2. Server is reachable!

        // Clear system health issue to allow navigation
        final healthCubit = GetIt.I<SystemHealthCubit>();
        healthCubit.clearIssue();
        await healthCubit.setManualOffline(false);

        // Sync offline timestamps before restoring session
        final timestampCubit = context.read<TimestampCubit>();
        await timestampCubit.syncPending();

        // Update UserProfileCubit with the fresh data
        if (mounted) {
          await context.read<UserProfileCubit>().loadUserProfile();
        }

        // Navigate back to the Dashboard (online)
        if (mounted) {
          context.goNamed(Routes.dashboardName);
        }
        return;
      }
    }

    final futures = <Future>[
      context.read<TimestampCubit>().loadState(
            forceOffline: isOfflineRoute,
            notificationTitle:
                context.l10n.timestamp_notification_shiftStartedTitle,
            notificationBody:
                context.l10n.timestamp_notification_shiftStartedBody,
          ),
    ];

    // Only force refresh user profile if we are NOT in offline mode
    if (!isOfflineRoute) {
      futures.add(_initUser(force: true));
    }

    await Future.wait(futures);
  }

  @override
  Widget build(BuildContext context) {
    // Watch states to determine global loading status
    final dashboardState = context.watch<DashboardCubit>().state;
    final userState = context.watch<UserProfileCubit>().state;
    final timestampState = context.watch<TimestampCubit>().state;

    final isLoading = dashboardState is DashboardLoading ||
        userState is UserProfileLoading ||
        timestampState is TimestampLoading;

    // Determine if we are in offline mode based on the route
    final isOfflineRoute =
        GoRouterState.of(context).uri.toString().contains('timestamp-offline');

    return PageScaffold(
      loading: isLoading,
      bodyOnlyLoading: true,
      onRefresh: _onRefresh,
      showBackButton: false,
      errorListener: (scaffold) {
        return MultiBlocListener(
          listeners: [
            BlocListener<TimestampCubit, TimestampCubitState>(
              listenWhen: (previous, current) => current is TimestampError,
              listener: (context, state) {
                if (state is TimestampError) {
                  TimestampErrorHandler.handle(
                    context,
                    state: state,
                    onRetry: () => _onRefresh(),
                  );
                }
              },
            ),
            BlocListener<UserProfileCubit, UserProfileState>(
              listenWhen: (previous, current) =>
                  current is UserProfileError &&
                  (previous is! UserProfileError ||
                      previous.message != current.message),
              listener: (context, state) {
                if (state is UserProfileError) {
                  ControlDialog.showError(
                    context,
                    message: state.message,
                  );
                }
              },
            ),
            BlocListener<DashboardCubit, DashboardState>(
              listenWhen: (previous, current) => current is DashboardError,
              listener: (context, state) {
                if (state is DashboardError) {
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
      body: TiledPageBody(
        collapseHeaderOnScroll: true,
        header: [
          [_buildAppBar(context)],
        ],
        groups: [
          [
            // Pass states directly since we are already watching them
            _buildGreeting(userState, timestampState),
            _buildPresence(userState),
            TimestampFeatureWidget(forceOffline: isOfflineRoute),
          ],
        ],
      ),
    );
  }

  Widget _buildAppBar(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return ModernAppBar(
      titleWidget: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Image.asset(
            isDark ? 'assets/logo/logo.png' : 'assets/logo/logo-light.png',
            width: 80,
            height: 80,
          ),
        ],
      ),
      showBackButton: false,
    );
  }

  Widget _buildGreeting(
      UserProfileState userState, TimestampCubitState timestampState) {
    String name = 'Utente';

    if (userState is UserProfileLoaded) {
      name =
          userState.user.dipendente?.firstName ?? userState.user.name ?? 'N/A';
    }

    return GreetingWidget(
      userName: name,
    );
  }

  Widget _buildPresence(UserProfileState state) {
    if (state is! UserProfileLoaded) return const SizedBox.shrink();

    final orari = state.user.dipendente?.orariLavorativi ?? [];
    if (orari.isEmpty) return const SizedBox.shrink();

    final presSlots = orari.map((o) => [o.start, o.end]).toList();
    return PresenceCard.fromRaw(rawSlots: presSlots);
  }
}

