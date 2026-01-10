import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_state.dart';

class ForgotPasswordOtpStep extends StatefulWidget {
  final String email;
  final String token;

  const ForgotPasswordOtpStep({
    super.key,
    required this.email,
    required this.token,
  });

  @override
  State<ForgotPasswordOtpStep> createState() => _ForgotPasswordOtpStepState();
}

class _ForgotPasswordOtpStepState extends State<ForgotPasswordOtpStep> {
  final _otpCtrl = TextEditingController();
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
    _otpCtrl.dispose();
    super.dispose();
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
    return BlocBuilder<ForgotPasswordCubit, ForgotPasswordState>(
      builder: (context, state) {
        final isLoading = state is ForgotPasswordLoading;
        final cs = Theme.of(context).colorScheme;
        final isValid = _otpCtrl.text.trim().length == 6;

        return Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            PinCodeControl(
              label: context.l10n.auth_forgotPassword_verifyCodeLabel,
              color: cs.primary,
              isEnabled: !isLoading,
              length: 6,
              onChanged: (code) {
                setState(() {
                  _otpCtrl.text = code;
                });
              },
            ),
            const SizedBox(height: LayoutConstants.kSectionSpacing),
            ControlButton(
              label: context.l10n.auth_forgotPassword_verifyButton,
              isEnabled: !isLoading && isValid,
              isLoading: isLoading,
              onPressed: () => context.read<ForgotPasswordCubit>().verifyCode(
                    _otpCtrl.text.trim(),
                    widget.token,
                  ),
            ),
            const SizedBox(height: 12),
            ControlButton(
              label: _resendCountdown > 0
                  ? context.l10n
                      .auth_forgotPassword_resendTimer(_resendCountdown)
                  : context.l10n.auth_forgotPassword_resendButton,
              variant: ButtonVariant.link,
              isEnabled: !isLoading && _resendCountdown == 0,
              onPressed: () {
                context
                    .read<ForgotPasswordCubit>()
                    .sendResetEmail(widget.email);
                _startResendTimer();
              },
            ),
          ],
        );
      },
    );
  }
}

