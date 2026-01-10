// Error connection page - migrated to use ConnectionErrorCubit
//
// Displays connection error with retry and settings functionality.
// Uses standalone implementation with Cubit state management.

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/connection_error_cubit.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/error_state.dart';
import 'package:get_it/get_it.dart';

class ErrorConnectionPage extends StatelessWidget {
  const ErrorConnectionPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<ConnectionErrorCubit>(
      create: (_) => GetIt.I<ConnectionErrorCubit>(),
      child: const _ErrorConnectionView(),
    );
  }
}

class _ErrorConnectionView extends StatelessWidget {
  const _ErrorConnectionView();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: BlocConsumer<ConnectionErrorCubit, ErrorState>(
        listener: (context, state) {
          if (state is ErrorActionFailure) {
            ControlDialog.showError(
              context,
              message: context.l10n.errorMessage(state.message),
            );
          }
        },
        builder: (context, state) {
          final cubit = context.read<ConnectionErrorCubit>();
          final isLoading = state is ErrorLoading;

          return LayoutBuilder(
            builder: (context, constraints) {
              return SingleChildScrollView(
                physics: const BouncingScrollPhysics(),
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    minHeight: constraints.maxHeight,
                  ),
                  child: Center(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 24,
                        vertical: 24,
                      ),
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 560),
                        child: _ErrorBody(
                          cubit: cubit,
                          isLoading: isLoading,
                        ),
                      ),
                    ),
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}

class _ErrorBody extends StatelessWidget {
  final ConnectionErrorCubit cubit;
  final bool isLoading;

  const _ErrorBody({
    required this.cubit,
    required this.isLoading,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final accent = cs.error;

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        // Icon
        Container(
          width: 88,
          height: 88,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: accent.withValues(alpha: 0.10),
          ),
          alignment: Alignment.center,
          child: Icon(
            PhosphorIcons.wifiSlash(PhosphorIconsStyle.light),
            size: 44,
            color: accent,
            shadows: [
              Shadow(
                color: Colors.black.withValues(alpha: 0.12),
                blurRadius: 2,
                offset: const Offset(1, 1),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),

        // Title + subtitle
        Text(
          context.l10n.noConnectionTitle,
          textAlign: TextAlign.center,
          style: tt.titleLarge?.copyWith(
            fontWeight: FontWeight.w700,
            color: cs.onSurface,
            letterSpacing: 0.2,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          context.l10n.noConnectionSubtitle,
          textAlign: TextAlign.center,
          style: tt.bodySmall?.copyWith(color: cs.onSurfaceVariant),
        ),

        const SizedBox(height: 10),

        // Message
        Text(
          context.l10n.noConnectionMessage,
          textAlign: TextAlign.center,
          style: tt.bodyMedium?.copyWith(
            color: cs.onSurface.withValues(alpha: 0.9),
            height: 1.35,
          ),
        ),

        // Tips box
        const SizedBox(height: 20),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.blue.withValues(alpha: 0.2),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Colors.blue),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(
                    PhosphorIcons.info(PhosphorIconsStyle.light),
                    color: Colors.blueAccent,
                    size: 20,
                  ),
                  const SizedBox(width: 8),
                  Text(
                    context.l10n.instructionsTitle,
                    style: tt.bodyLarge?.copyWith(
                      height: 1.4,
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                context.l10n.noConnectionTips,
                style: tt.bodySmall?.copyWith(height: 1.4, fontSize: 12),
              ),
            ],
          ),
        ),

        const SizedBox(height: 24),

        // Actions
        Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (isLoading)
              const Center(
                child: Padding(
                  padding: EdgeInsets.all(16),
                  child: CircularProgressIndicator(),
                ),
              )
            else ...[
              ControlButton(
                label: context.l10n.retry,
                onPressed: () => cubit.retry(),
              ),
              const SizedBox(height: 10),
              ControlButton(
                label: context.l10n.openNetworkSettings,
                onPressed: () => cubit.openSettings(),
                variant: ButtonVariant.outlined,
              ),
            ],
          ],
        ),
      ],
    );
  }
}

