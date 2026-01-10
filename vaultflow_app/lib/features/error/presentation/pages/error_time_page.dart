// Error time page - migrated to use TimeErrorCubit
//
// Displays system time error with settings access

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/time_error_cubit.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/error_state.dart';
import 'package:get_it/get_it.dart';

class ErrorTimePage extends StatelessWidget {
  const ErrorTimePage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<TimeErrorCubit>(
      create: (_) => GetIt.I<TimeErrorCubit>(),
      child: Scaffold(
        body: BlocConsumer<TimeErrorCubit, ErrorState>(
          listener: (context, state) {
            if (state is ErrorActionFailure) {
              ControlDialog.showError(
                context,
                message: context.l10n.errorMessage(state.message),
              );
            }
          },
          builder: (context, state) {
            final cubit = context.read<TimeErrorCubit>();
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
                                  PhosphorIcons.clockCounterClockwise(
                                      PhosphorIconsStyle.light),
                                  size: 44,
                                  color: accent),
                            ),
                            const SizedBox(height: 16),
                            Text(context.l10n.invalidSystemTimeTitle,
                                textAlign: TextAlign.center,
                                style: tt.titleLarge
                                    ?.copyWith(fontWeight: FontWeight.w700)),
                            const SizedBox(height: 4),
                            Text(context.l10n.invalidSystemTimeSubtitle,
                                textAlign: TextAlign.center,
                                style: tt.bodySmall
                                    ?.copyWith(color: cs.onSurfaceVariant)),
                            const SizedBox(height: 10),
                            Text(context.l10n.invalidSystemTimeMessage,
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
                              child: Text(context.l10n.invalidSystemTimeTips,
                                  style: tt.bodySmall),
                            ),
                            const SizedBox(height: 24),
                            if (isLoading)
                              const CircularProgressIndicator()
                            else ...[
                              ControlButton(
                                  label: context.l10n.openDateTimeSettings,
                                  onPressed: () => cubit.openSettings(),
                                  variant: ButtonVariant.filled),
                              const SizedBox(height: 10),
                              ControlButton(
                                  label: context.l10n.retry,
                                  onPressed: () => cubit.retry(),
                                  variant: ButtonVariant.outlined),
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
      ),
    );
  }
}

