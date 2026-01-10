import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/forgot_password_state.dart';

class ForgotPasswordEmailStep extends StatefulWidget {
  const ForgotPasswordEmailStep({super.key});

  @override
  State<ForgotPasswordEmailStep> createState() =>
      _ForgotPasswordEmailStepState();
}

class _ForgotPasswordEmailStepState extends State<ForgotPasswordEmailStep> {
  final _emailCtrl = TextEditingController();
  final _emailFocus = FocusNode();

  @override
  void initState() {
    super.initState();
    final cubit = context.read<ForgotPasswordCubit>();
    final state = cubit.state;
    if (state is ForgotPasswordEmailLoaded) {
      _emailCtrl.text = state.email;
    } else {
      cubit.loadLastEmail();
    }
  }

  @override
  void dispose() {
    _emailCtrl.dispose();
    _emailFocus.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<ForgotPasswordCubit, ForgotPasswordState>(
      builder: (context, state) {
        final isLoading = state is ForgotPasswordLoading;
        final theme = Theme.of(context);
        final cs = theme.colorScheme;

        return Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: LayoutConstants.kSectionSpacing),
            TextControl(
              prefixIcon:
                  Icon(PhosphorIcons.envelope(PhosphorIconsStyle.light)),
              color: cs.primary,
              label: context.l10n.auth_emailLabel,
              placeholder: context.l10n.auth_emailPlaceholder,
              controller: _emailCtrl,
              focusNode: _emailFocus,
              isEnabled: !isLoading,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.done,
              onChanged: (_) => setState(() {}),
              autofillHints: const [AutofillHints.email],
            ),
            const SizedBox(height: LayoutConstants.kSectionSpacing),
            ControlButton(
              label: context.l10n.auth_forgotPassword_sendCodeButton,
              isEnabled: !isLoading && _emailCtrl.text.trim().isNotEmpty,
              isLoading: isLoading,
              onPressed: () => context
                  .read<ForgotPasswordCubit>()
                  .sendResetEmail(_emailCtrl.text.trim()),
            ),
          ],
        );
      },
    );
  }
}

