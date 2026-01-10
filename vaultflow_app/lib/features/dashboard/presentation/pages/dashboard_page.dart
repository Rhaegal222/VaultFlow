import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/features/dashboard/presentation/cubit/dashboard_cubit.dart';
import 'package:vaultflow_app/features/dashboard/presentation/cubit/dashboard_state.dart';
import 'package:vaultflow_app/features/dashboard/presentation/widgets/dashboard_menu.dart';
import 'package:vaultflow_app/features/dashboard/presentation/widgets/greeting_feature_widget.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_cubit.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/logic/timestamp_error_handler.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/action_button_builder.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_stamps_feature_widget.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_status_feature_widget.dart';
import 'package:vaultflow_app/features/timestamp/presentation/logic/timestamp_action_handler.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/work_schedule_feature_widget.dart';
import 'package:vaultflow_app/features/version_control/presentation/cubit/version_control_cubit.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/layouts/row_layout.dart';

class DashboardPage extends StatelessWidget {
  const DashboardPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DashboardCubit>(
      create: (_) => GetIt.I<DashboardCubit>()..loadDashboard(),
      child: const DashboardView(),
    );
  }
}

class DashboardView extends StatefulWidget {
  const DashboardView({super.key});

  @override
  State<DashboardView> createState() => _DashboardViewState();
}

class _DashboardViewState extends State<DashboardView> {
  static const _source = 'DashboardPage';
  bool _isButtonDisabled = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _initData();
    });
  }

  Future<void> _initData() async {
    // Check for manual offline mode
    final isOffline = GetIt.I<SystemHealthCubit>().isManualOffline;
    if (isOffline) {
      GetIt.I<LogMessageUseCase>().info(
        '📱 Starting Dashboard in Manual Offline Mode',
        tag: 'DashboardPage',
      );
    }

    // Trigger Dashboard and Timestamp cubits reload
    // Note: UserProfile is already loaded during bootstrap
    context.read<DashboardCubit>().loadDashboard();
    await _initTimestamp(forceOffline: isOffline);
    if (!mounted) return;
    await _initUser(forceOffline: isOffline);
  }

  Future<void> _initTimestamp(
      {bool force = false, bool forceOffline = false}) async {
    if (!mounted) return;
    await context.read<TimestampCubit>().loadState(
          forceRefresh: force,
          forceOffline: forceOffline,
        );
  }

  Future<void> _initUser(
      {bool force = false, bool forceOffline = false}) async {
    if (!mounted) return;
    final userProfileCubit = context.read<UserProfileCubit>();
    if (userProfileCubit.state is UserProfileLoaded && !force && !forceOffline)
      return;
    await userProfileCubit.loadUserProfile(
        forceOffline: forceOffline, forceRefresh: force);
  }

  Future<void> _onRefresh() async {
    GetIt.I<LogMessageUseCase>().info('Pull-to-refresh… [$_source] 🔄');
    // Refresh both timestamp and user profile (to update permissions/schedule/notifications)
    // Use silentRefresh to keep UI visible (especially debug icon)
    await Future.wait([
      _initUser(force: true),
      _initTimestamp(force: true),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    // Watch states to determine global loading status
    final isLoading = context
            .select((DashboardCubit c) => c.state is DashboardLoading) ||
        context.select((UserProfileCubit c) => c.state is UserProfileLoading) ||
        context.select((TimestampCubit c) => c.state is TimestampLoading);

    // Recuperiamo gli stati senza "osservarli" per evitare rebuild inutili qui.
    // I widget interni (come GreetingFeatureWidget) useranno i propri BlocBuilder.
    final timestampState = context.read<TimestampCubit>().state;

    return TiledPageScaffold(
      loading: isLoading,
      onRefresh: _onRefresh,
      showBackButton: false,
      collapseHeaderOnScroll: true,
      titleWidget: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Image.asset(
            Theme.of(context).brightness == Brightness.dark
                ? 'assets/logo/logo.png'
                : 'assets/logo/logo-light.png',
            width: 80,
            height: 80,
          ),
        ],
      ),
      actions: [
        IconButtonSpec(
          icon: PhosphorIcons.list(PhosphorIconsStyle.light),
          onPressed: () => showDashboardMenu(context),
          showBadge: GetIt.I<VersionControlCubit>().updateAvailable,
        ),
      ],
      errorListener: (scaffold) {
        return MultiBlocListener(
          listeners: [
            // In dashboard_page.dart

            BlocListener<TimestampCubit, TimestampCubitState>(
              listenWhen: (previous, current) => current is TimestampError,
              listener: (context, state) {
                if (state is TimestampError) {
                  // Usiamo l'handler centralizzato
                  TimestampErrorHandler.handle(
                    context,
                    state: state,
                    onRetry: () {
                      _initTimestamp(force: true);
                    },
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
      groups: [
        [
          const GreetingFeatureWidget(),
          const ControlRow(
            children: [
              WorkScheduleFeatureWidget(),
              DailyStampsFeatureWidget(),
            ],
          ),
        ],
        [_buildActionButtons(context, timestampState)],
        [
          const DailyStatusFeatureWidget(),
        ]
      ],
    );
  }

  Widget _buildActionButtons(BuildContext context, TimestampCubitState state) {
    bool isStamped = false;
    bool isOfflineMode = false;
    JustificationType? requiredJustification;
    final bool isLoading = state is TimestampLoading;

    if (state is TimestampLoaded) {
      isStamped = state.state.isActive;
      isOfflineMode = state.state.isOffline;
      requiredJustification = state.state.requiredJustification;
    }

    // Logic handler
    final handler = TimestampActionHandler(context: context);

    return Padding(
      padding: const EdgeInsets.only(top: 8.0, bottom: 12.0),
      child: ActionButtonBuilder(
        isStamped: isStamped,
        isOfflineMode: isOfflineMode,
        requiredJustification: requiredJustification,
        isLoading: isLoading,
        isDisabled: _isButtonDisabled,
        onStamp: () async {
          if (_isButtonDisabled) return;
          setState(() => _isButtonDisabled = true);
          try {
            await handler.handleRawStampAction(state);
          } finally {
            if (mounted) setState(() => _isButtonDisabled = false);
          }
        },
        onJustify: () => handler.handleJustificationAction(state),
      ).build(context),
    );
  }
}

