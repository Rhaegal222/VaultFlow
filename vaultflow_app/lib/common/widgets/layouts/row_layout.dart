import 'package:flutter/material.dart';

class ControlRow extends StatelessWidget {
  final List<Widget> children;
  final double spacing;

  const ControlRow({super.key, required this.children, this.spacing = 8.0});

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: children
          .expand((child) => [Expanded(child: child), SizedBox(width: spacing)])
          .take(children.length * 2 - 1)
          .toList(),
    );
  }
}
