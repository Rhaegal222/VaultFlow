import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:go_router/go_router.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/app/presentation/pages/loading_page.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/two_factor_verify_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/two_factor_verify_state.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';
import 'package:get_it/get_it.dart';

class TwoFactorVerifyPage extends StatelessWidget {
  const TwoFactorVerifyPage({super.key});

  @override
  Widget build(BuildContext context) {
    final tempToken = GoRouterState.of(context).extra as String?;

    if (tempToken == null) {
      return Scaffold(
        body:
            Center(child: Text(context.l10n.auth_twoFactor_errorMissingToken)),
      );
    }

    return BlocProvider(
      create: (_) => GetIt.I<TwoFactorVerifyCubit>(),
      child: TwoFactorVerifyView(tempToken: tempToken),
    );
  }
}

class TwoFactorVerifyView extends StatefulWidget {
  final String tempToken;
  const TwoFactorVerifyView({super.key, required this.tempToken});

  @override
  State<TwoFactorVerifyView> createState() => _TwoFactorVerifyViewState();
}

class _TwoFactorVerifyViewState extends State<TwoFactorVerifyView> {
  final _codeCtrl = TextEditingController();
  final _codeFocus = FocusNode();
  Timer? _resendTimer;
  int _resendCountdown = 60;

  @override
  void initState() {
    super.initState();
    _startResendTimer();
  }

  @override
  void dispose() {
    _resendTimer?.cancel();
    _codeCtrl.dispose();
    _codeFocus.dispose();
    super.dispose();
  }

  Widget _buildLogoIcon(ThemeData theme) {
    final cs = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return Container(
      width: 120,
      height: 120,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: cs.primary.withValues(alpha: 0.1),
      ),
      padding: const EdgeInsets.all(16),
      child: Icon(
        PhosphorIcons.shield(PhosphorIconsStyle.light),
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
    );
  }

  List<Widget> _buildHeader(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return [
      _buildLogoIcon(theme),
      Text(
        context.l10n.auth_twoFactor_title,
        style: tt.headlineSmall?.copyWith(
          fontWeight: FontWeight.bold,
          color: cs.onSurface,
        ),
        textAlign: TextAlign.center,
      ),
      Text(
        context.l10n.auth_twoFactor_subtitle,
        style: tt.bodyMedium?.copyWith(
          color: cs.onSurface.withValues(alpha: 0.7),
        ),
        textAlign: TextAlign.center,
      ),
    ];
  }

  Widget _buildForm(bool isLoading) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return PinCodeControl(
      label: context.l10n.auth_twoFactor_codeLabel,
      color: cs.primary,
      isEnabled: !isLoading,
      length: 6,
      // Removed onCompleted - user must click Verifica button
      onChanged: (code) {
        // Update local state to track code completion
        setState(() {
          _codeCtrl.text = code;
        });
      },
    );
  }

  Widget _buildActions(BuildContext context, bool isLoading) {
    final cubit = context.read<TwoFactorVerifyCubit>();
    final isValid = _codeCtrl.text.trim().length == 6;

    return Column(
      children: [
        ControlButton(
          label: context.l10n.auth_twoFactor_verifyButton,
          isEnabled: !isLoading && isValid,
          isLoading: isLoading,
          onPressed: () => cubit.verifyCode(
            _codeCtrl.text.trim(),
            widget.tempToken,
          ),
        ),
        const SizedBox(height: LayoutConstants.kTileSpacing),
        ControlButton(
          label: _resendCountdown > 0
              ? context.l10n.auth_twoFactor_resendTimer(_resendCountdown)
              : context.l10n.auth_twoFactor_resendButton,
          variant: ButtonVariant.link,
          isEnabled: !isLoading && _resendCountdown == 0,
          onPressed: () {
            cubit.resendCode(widget.tempToken);
            _startResendTimer();
          },
        ),
      ],
    );
  }

  void _startResendTimer() {
    _resendTimer?.cancel();

    if (kDebugMode) {
      setState(() {
        _resendCountdown = 0;
      });
      return;
    }

    setState(() {
      _resendCountdown = 60;
    });
    _resendTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (_resendCountdown == 0) {
        timer.cancel();
      } else {
        setState(() {
          _resendCountdown--;
        });
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return MultiBlocListener(
      listeners: [
        // Listen to 2FA verification state
        BlocListener<TwoFactorVerifyCubit, TwoFactorVerifyState>(
          listenWhen: (previous, current) =>
              current is TwoFactorVerifySuccess ||
              current is TwoFactorVerifyFailure ||
              current is TwoFactorResendSuccess ||
              current is TwoFactorResendFailure,
          listener: (context, state) {
            if (state is TwoFactorVerifySuccess) {
              // Trigger user profile loading after successful 2FA
              context.read<UserProfileCubit>().loadUserProfile();
            } else if (state is TwoFactorVerifyFailure) {
              // Use localized generic error message instead of potentially raw/technical message
              ControlDialog.showError(
                context,
                message: context.l10n.core_unexpected_error,
              );
            } else if (state is TwoFactorResendSuccess) {
              _startResendTimer();
              ControlDialog.showSuccess(
                context,
                message: state.message,
              );
            } else if (state is TwoFactorResendFailure) {
              // Use localized generic error message instead of potentially raw/technical message
              ControlDialog.showError(
                context,
                message: context.l10n.core_unexpected_error,
              );
            }
          },
        ),
        // Listen to UserProfile state - navigate only when loaded
        BlocListener<UserProfileCubit, UserProfileState>(
          listenWhen: (previous, current) =>
              current is UserProfileLoaded || current is UserProfileError,
          listener: (context, state) {
            if (state is UserProfileLoaded) {
              // User profile loaded successfully, now navigate to dashboard
              context.go('/dashboard');
            } else if (state is UserProfileError) {
              // Use localized generic error message instead of potentially raw/technical message
              ControlDialog.showError(
                context,
                message: context.l10n.core_unexpected_error,
              );
            }
          },
        ),
      ],
      child: BlocBuilder<TwoFactorVerifyCubit, TwoFactorVerifyState>(
        builder: (context, state) {
          if (state is TwoFactorVerifySuccess) {
            return const LoadingPage();
          }
          final isLoading = state is TwoFactorVerifyLoading;

          return PageScaffold(
            title: '',
            body: TiledPageContent(
              centered: true,
              groups: [
                _buildHeader(context),
                [_buildForm(isLoading)],
                [_buildActions(context, isLoading)],
              ],
            ),
          );
        },
      ),
    );
  }
}

