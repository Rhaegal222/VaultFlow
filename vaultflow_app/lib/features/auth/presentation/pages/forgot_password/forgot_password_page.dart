import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_state.dart';
import 'package:vaultflow_app/features/auth/presentation/pages/forgot_password/steps/forgot_password_email_step.dart';
import 'package:vaultflow_app/features/auth/presentation/pages/forgot_password/steps/forgot_password_otp_step.dart';
import 'package:vaultflow_app/features/auth/presentation/pages/forgot_password/steps/forgot_password_reset_step.dart';
import 'package:vaultflow_app/features/auth/presentation/pages/forgot_password/steps/forgot_password_success_step.dart';
import 'package:get_it/get_it.dart';

class ForgotPasswordPage extends StatelessWidget {
  const ForgotPasswordPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => GetIt.I<ForgotPasswordCubit>(),
      child: const ForgotPasswordView(),
    );
  }
}

class ForgotPasswordView extends StatelessWidget {
  const ForgotPasswordView({super.key});

  Widget _buildLogoIcon(ThemeData theme, bool emailSent, bool success) {
    final cs = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    IconData icon;
    if (success) {
      icon = PhosphorIcons.checkCircle(PhosphorIconsStyle.light);
    } else if (emailSent) {
      icon = PhosphorIcons.shield(PhosphorIconsStyle.light);
    } else {
      icon = PhosphorIcons.lockKey(PhosphorIconsStyle.light);
    }

    return Center(
      child: Container(
        width: 120,
        height: 120,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: cs.primary.withValues(alpha: 0.1),
        ),
        padding: const EdgeInsets.all(16),
        child: Icon(
          icon,
          size: 56,
          color: cs.primary,
          shadows: [
            Shadow(
              color: isDark ? Colors.white24 : Colors.black26,
              blurRadius: 1,
              offset: const Offset(0.5, 0.5),
            ),
          ],
        ),
      ),
    );
  }

  List<Widget> _buildHeaderWidgets(
      BuildContext context, ForgotPasswordState state) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    String title;
    String subtitle;

    if (state is ForgotPasswordSuccess) {
      title = context.l10n.auth_forgotPassword_successTitle;
      subtitle = context.l10n.auth_forgotPassword_successSubtitle;
    } else if (state is ForgotPasswordCodeVerified) {
      title = context.l10n.auth_forgotPassword_newPasswordTitle;
      subtitle = context.l10n.auth_forgotPassword_newPasswordSubtitle;
    } else if (state is ForgotPasswordOtpSent) {
      title = context.l10n.auth_forgotPassword_verifyCodeTitle;
      subtitle = context.l10n.auth_forgotPassword_verifyCodeSubtitle;
    } else {
      title = context.l10n.auth_forgotPassword_recoverTitle;
      subtitle = context.l10n.auth_forgotPassword_recoverSubtitle;
    }

    final emailSent = state is ForgotPasswordOtpSent ||
        state is ForgotPasswordCodeVerified; // Keep shield icon for these steps
    final success = state is ForgotPasswordSuccess;

    return [
      _buildLogoIcon(theme, emailSent, success),
      Text(
        title,
        style: tt.headlineSmall?.copyWith(
          fontWeight: FontWeight.bold,
          color: cs.onSurface,
        ),
        textAlign: TextAlign.center,
      ),
      Text(
        subtitle,
        style: tt.bodyMedium?.copyWith(
          color: cs.onSurface.withValues(alpha: 0.7),
        ),
        textAlign: TextAlign.center,
      ),
    ];
  }

  Widget _buildContent(BuildContext context, ForgotPasswordState state) {
    if (state is ForgotPasswordSuccess) {
      return const ForgotPasswordSuccessStep();
    } else if (state is ForgotPasswordCodeVerified) {
      return ForgotPasswordResetStep(token: state.token);
    } else if (state is ForgotPasswordOtpSent) {
      return ForgotPasswordOtpStep(email: state.email, token: state.token);
    } else {
      return const ForgotPasswordEmailStep();
    }
  }

  @override
  Widget build(BuildContext context) {
    return BlocConsumer<ForgotPasswordCubit, ForgotPasswordState>(
      listenWhen: (previous, current) =>
          current is ForgotPasswordFailure || current is ForgotPasswordSuccess,
      listener: (context, state) {
        if (state is ForgotPasswordFailure) {
          // Use localized generic error message instead of potentially raw/technical message
          ControlDialog.showError(
            context,
            message: context.l10n.core_unexpected_error,
          );
        } else if (state is ForgotPasswordSuccess) {
          ControlDialog.showSuccess(
            context,
            message: context.l10n.auth_forgotPassword_successMessage,
          ).then((_) {
            if (context.mounted) {
              NavigationService.I.goSafe(Routes.login);
            }
          });
        }
      },
      builder: (context, state) {
        final cubit = context.read<ForgotPasswordCubit>();
        final canPop = state is! ForgotPasswordOtpSent &&
            state is! ForgotPasswordCodeVerified;

        return PageScaffold(
          title: '',
          body: PopScope(
            canPop: canPop,
            onPopInvokedWithResult: (didPop, result) {
              if (didPop) return;
              cubit.reset();
            },
            child: TiledPageContent(
              centered: true,
              groups: [
                _buildHeaderWidgets(context, state),
                [_buildContent(context, state)],
              ],
            ),
          ),
        );
      },
    );
  }
}

