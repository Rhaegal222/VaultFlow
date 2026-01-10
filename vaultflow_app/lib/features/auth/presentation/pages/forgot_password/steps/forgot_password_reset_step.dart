import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_state.dart';

class ForgotPasswordResetStep extends StatefulWidget {
  final String token;

  const ForgotPasswordResetStep({
    super.key,
    required this.token,
  });

  @override
  State<ForgotPasswordResetStep> createState() =>
      _ForgotPasswordResetStepState();
}

class _ForgotPasswordResetStepState extends State<ForgotPasswordResetStep> {
  final _newPassCtrl = TextEditingController();
  final _newPassFocus = FocusNode();

  @override
  void dispose() {
    _newPassCtrl.dispose();
    _newPassFocus.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<ForgotPasswordCubit, ForgotPasswordState>(
      builder: (context, state) {
        final isLoading = state is ForgotPasswordLoading;
        final cs = Theme.of(context).colorScheme;
        final isValid = _newPassCtrl.text.isNotEmpty;

        return Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            PasswordControl(
              prefixIcon: Icon(PhosphorIcons.lockKey(PhosphorIconsStyle.light)),
              color: cs.primary,
              label: context.l10n.auth_forgotPassword_newPasswordLabel,
              controller: _newPassCtrl,
              focusNode: _newPassFocus,
              isEnabled: !isLoading,
              onChanged: (_) => setState(() {}),
              autofillHints: const [AutofillHints.newPassword],
            ),
            const SizedBox(height: LayoutConstants.kSectionSpacing),
            ControlButton(
              label: context.l10n.auth_forgotPassword_resetButton,
              isEnabled: !isLoading && isValid,
              isLoading: isLoading,
              onPressed: () =>
                  context.read<ForgotPasswordCubit>().resetPassword(
                        widget.token,
                        _newPassCtrl.text,
                      ),
            ),
            const SizedBox(height: 12),
            ControlButton(
              label: context.l10n.auth_forgotPassword_backButton,
              variant: ButtonVariant.link,
              isEnabled: !isLoading,
              onPressed: () {
                context.read<ForgotPasswordCubit>().reset();
              },
            ),
          ],
        );
      },
    );
  }
}

