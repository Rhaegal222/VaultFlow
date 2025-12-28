// lib/core/ui/controls/dialogs/custom_dialog_body.dart

import 'package:flutter/material.dart';

class CustomDialogBody extends StatelessWidget {
  final Widget child;
  final EdgeInsetsGeometry padding;
  final MainAxisSize mainAxisSize;
  final CrossAxisAlignment crossAxisAlignment;

  const CustomDialogBody({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(0),
    this.mainAxisSize = MainAxisSize.min,
    this.crossAxisAlignment = CrossAxisAlignment.stretch,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: padding,
      child: Column(
        mainAxisSize: mainAxisSize,
        crossAxisAlignment: crossAxisAlignment,
        children: [
          child,
        ],
      ),
    );
  }
}
