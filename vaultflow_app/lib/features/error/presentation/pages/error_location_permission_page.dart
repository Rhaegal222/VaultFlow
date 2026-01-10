// Error location permission page - migrated to use LocationErrorCubit
//
// Displays location permission denied error with settings access

import 'dart:io' show Platform;
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/location_error_cubit.dart';
import 'package:vaultflow_app/features/error/presentation/cubit/error_state.dart';
import 'package:get_it/get_it.dart';

class ErrorLocationPermissionPage extends StatelessWidget {
  const ErrorLocationPermissionPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<LocationErrorCubit>(
      create: (_) => GetIt.I<LocationErrorCubit>(),
      child: const _ErrorLocationPermissionView(),
    );
  }
}

class _ErrorLocationPermissionView extends StatelessWidget {
  const _ErrorLocationPermissionView();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: BlocConsumer<LocationErrorCubit, ErrorState>(
        listener: (context, state) {
          if (state is ErrorActionFailure) {
            ControlDialog.showError(
              context,
              message: context.l10n.errorMessage(state.message),
            );
          }
        },
        builder: (context, state) {
          final cubit = context.read<LocationErrorCubit>();
          final theme = Theme.of(context);
          final cs = theme.colorScheme;
          final tt = theme.textTheme;
          final accent = cs.error;
          final isLoading = state is ErrorLoading;

          final title = context.l10n.locationPermissionDeniedTitle;
          final subtitle = Platform.isIOS
              ? context.l10n.locationPermissionDeniedSubtitleIos
              : context.l10n.locationPermissionDeniedSubtitleAndroid;

          final message = Platform.isIOS
              ? context.l10n.locationPermissionDeniedMessageIos
              : context.l10n.locationPermissionDeniedMessageAndroid;

          final tips = Platform.isIOS
              ? context.l10n.locationPermissionDeniedTipsIos
              : context.l10n.locationPermissionDeniedTipsAndroid;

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
                                PhosphorIcons.shieldWarning(
                                    PhosphorIconsStyle.light),
                                size: 44,
                                color: accent),
                          ),
                          const SizedBox(height: 16),
                          Text(title,
                              textAlign: TextAlign.center,
                              style: tt.titleLarge
                                  ?.copyWith(fontWeight: FontWeight.w700)),
                          const SizedBox(height: 4),
                          Text(subtitle,
                              textAlign: TextAlign.center,
                              style: tt.bodySmall
                                  ?.copyWith(color: cs.onSurfaceVariant)),
                          const SizedBox(height: 10),
                          Text(message,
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
                            child: Text(tips, style: tt.bodySmall),
                          ),
                          const SizedBox(height: 24),
                          if (isLoading)
                            const CircularProgressIndicator()
                          else ...[
                            ControlButton(
                                label: context.l10n.allow,
                                onPressed: () => cubit.requestPermissions(),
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
    );
  }
}

