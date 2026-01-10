import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/password_control.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class DebugAccessDialog {
  const DebugAccessDialog._();

  static Future<String?> show(BuildContext context) async {
    final GlobalKey<_DebugAccessBodyState> key = GlobalKey();

    return ControlDialog.show<String>(
      context: context,
      title: context.l10n.debug_access_title,
      child: _DebugAccessBody(key: key),
      actions: [
        DialogAction(
          label: context.l10n.debug_access_cancel,
          onPressed: () {},
        ),
        DialogAction(
          label: context.l10n.debug_access_unlock,
          isPrimary: true,
          autoPop: false,
          onPressed: () {
            if (key.currentState != null) {
              final text = key.currentState!.controller.text;
              Navigator.of(context, rootNavigator: true).pop(text);
            }
          },
        ),
      ],
    );
  }
}

class _DebugAccessBody extends StatefulWidget {
  const _DebugAccessBody({super.key});

  @override
  State<_DebugAccessBody> createState() => _DebugAccessBodyState();
}

class _DebugAccessBodyState extends State<_DebugAccessBody> {
  late final TextEditingController controller;

  @override
  void initState() {
    super.initState();
    controller = TextEditingController();
  }

  @override
  void dispose() {
    controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return PasswordControl(
      controller: controller,
      label: context.l10n.common_password,
      autofillHints: const [AutofillHints.password],
      showEye: true,
      isDestructive: false,
    );
  }
}

