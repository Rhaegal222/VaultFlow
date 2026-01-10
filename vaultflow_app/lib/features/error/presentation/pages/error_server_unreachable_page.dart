// Error server unreachable page - migrated to use ServerUnreachableErrorCubit
//
// Displays server unreachable error with retry functionality

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/server_unreachable_error_cubit.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/error_state.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:vaultflow_app/features/system_health/presentation/cubit/system_health_cubit.dart';

class ErrorServerUnreachablePage extends StatelessWidget {
  const ErrorServerUnreachablePage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<ServerUnreachableErrorCubit>(
      create: (_) => GetIt.I<ServerUnreachableErrorCubit>(),
      child: const _ErrorServerUnreachableView(),
    );
  }
}

class _ErrorServerUnreachableView extends StatelessWidget {
  const _ErrorServerUnreachableView();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: BlocConsumer<ServerUnreachableErrorCubit, ErrorState>(
        listener: (context, state) {
          if (state is ErrorActionFailure) {
            ControlDialog.showError(
              context,
              message: context.l10n.errorMessage(state.message),
            );
          }
        },
        builder: (context, state) {
          final cubit = context.read<ServerUnreachableErrorCubit>();
          final theme = Theme.of(context);
          final cs = theme.colorScheme;
          final tt = theme.textTheme;
          final accent = cs.error;
          final isLoading = state is ErrorLoading;

          return LayoutBuilder(
            builder: (context, constraints) => SingleChildScrollView(
              physics: const BouncingScrollPhysics(),
              child: ConstrainedBox(
                constraints: BoxConstraints(minHeight: constraints.maxHeight),
                child: Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 560),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(
                            width: 88,
                            height: 88,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: accent.withValues(alpha: 0.10),
                            ),
                            child: Icon(
                                PhosphorIcons.cloudSlash(
                                    PhosphorIconsStyle.light),
                                size: 44,
                                color: accent),
                          ),
                          const SizedBox(height: 16),
                          Text(context.l10n.serverUnreachableTitle,
                              textAlign: TextAlign.center,
                              style: tt.titleLarge
                                  ?.copyWith(fontWeight: FontWeight.w700)),
                          const SizedBox(height: 4),
                          Text(context.l10n.serverUnreachableSubtitle,
                              textAlign: TextAlign.center,
                              style: tt.bodySmall
                                  ?.copyWith(color: cs.onSurfaceVariant)),
                          const SizedBox(height: 10),
                          Text(context.l10n.serverUnreachableMessage,
                              textAlign: TextAlign.center,
                              style: tt.bodyMedium),
                          const SizedBox(height: 20),
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(16),
                            decoration: BoxDecoration(
                              color: Colors.blue.withValues(alpha: 0.2),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: Colors.blue),
                            ),
                            child: Text(context.l10n.serverUnreachableTips,
                                style: tt.bodySmall),
                          ),
                          const SizedBox(height: 24),
                          if (isLoading)
                            const CircularProgressIndicator()
                          else ...[
                            ControlButton(
                                label: context.l10n.retry,
                                onPressed: () => cubit.retry(),
                                variant: ButtonVariant.filled),
                            const SizedBox(height: 10),
                            // Only show offline timesheet if user is authenticated
                            BlocBuilder<UserProfileCubit, UserProfileState>(
                              builder: (context, userState) {
                                final isAuthenticated =
                                    userState is UserProfileLoaded;
                                if (!isAuthenticated) {
                                  return const SizedBox.shrink();
                                }
                                return ControlButton(
                                    label: context.l10n.offlineTimesheet,
                                    onPressed: () async {
                                      // Enable manual offline mode to suppress further health checks on resume
                                      await GetIt.I<SystemHealthCubit>()
                                          .setManualOffline(true);
                                      GetIt.I<LogMessageUseCase>().info(
                                          'Offline Timesheet button pressed [ErrorServerUnreachablePage] 🔘');
                                      if (context.mounted) {
                                        NavigationService.I.goNamedSafe(Routes
                                            .errorServerUnreachableTimestampOfflineName);
                                      }
                                    },
                                    variant: ButtonVariant.outlined);
                              },
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}

