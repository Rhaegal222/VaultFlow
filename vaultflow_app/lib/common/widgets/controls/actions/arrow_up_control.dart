import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/base/access_policy.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';

class ArrowUpControl extends UiControl {
  final VoidCallback? onPressed;

  const ArrowUpControl({
    super.key,
    this.onPressed,
    super.isEnabled = true,
    super.isDestructive = false,
    super.wrapWithDecorator = true,
    super.requiredPermissions = const {},
    super.accessPolicy = AccessPolicy.hide,
  }) : super(label: null);

  /// Restituisce la freccia dentro uno [Positioned] centro-orizzontale sopra uno Stack
  static Widget overlay({
    required BuildContext context,
    required ScrollController scrollController,
    bool isEnabled = true,
    bool wrapWithDecorator = true,
    double top = 0,
    double? bottom,
    Alignment alignment = Alignment.center,
  }) {
    return Positioned(
      top: top,
      bottom: bottom,
      left: 0,
      right: 0,
      child: Align(
        alignment: alignment,
        child: ArrowUpControl(
          onPressed: () {
            scrollController.animateTo(
              0,
              duration: const Duration(milliseconds: 400),
              curve: Curves.easeInOut,
            );
          },
          isEnabled: isEnabled,
          wrapWithDecorator: wrapWithDecorator,
        ),
      ),
    );
  }

  @override
  Widget buildCore(BuildContext context) {
    return SizedBox(
      width: 44,
      height: 44,
      child: IconButton(
        onPressed: isEnabled ? onPressed : null,
        icon: Icon(
          PhosphorIcons.arrowUp(PhosphorIconsStyle.light),
          size: 22,
        ),
        splashRadius: 20,
      ).applyControlWrapper(
          context: context, wrapWithDecorator: wrapWithDecorator),
    );
  }
}

