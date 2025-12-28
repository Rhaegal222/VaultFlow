import 'package:flutter/material.dart';
import 'package:vaultflow/app/routing/generated/routing_tree.g.dart';
import 'package:vaultflow/app/routing/navigation/navigation_service.dart';
import 'package:vaultflow/common/widgets/controls/controls.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';

class ForgotPasswordSuccessStep extends StatelessWidget {
  const ForgotPasswordSuccessStep({super.key});

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        ControlButton(
          label: context.l10n.auth_backToLogin,
          onPressed: () => NavigationService.I.goSafe(Routes.login),
        ),
      ],
    );
  }
}
