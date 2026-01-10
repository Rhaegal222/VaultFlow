import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class BottomBarControl extends UiControl {
  final VoidCallback? onFilterTap;
  final VoidCallback? onShareTap;
  final VoidCallback? onAddTap;

  const BottomBarControl({
    super.key,
    this.onFilterTap,
    this.onShareTap,
    this.onAddTap,
    super.isEnabled,
  });

  @override
  Widget buildCore(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.surface,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceAround,
        children: [
          IconButton(
            icon: Icon(PhosphorIcons.funnelSimple(PhosphorIconsStyle.light)),
            onPressed: isEnabled ? onFilterTap : null,
            color: Theme.of(context).colorScheme.onSurfaceVariant,
          ),
          FloatingActionButton(
            onPressed: isEnabled ? onAddTap : null,
            elevation: 0,
            backgroundColor: Theme.of(context).colorScheme.primary,
            foregroundColor: Theme.of(context).colorScheme.onPrimary,
            child: Icon(PhosphorIcons.plus(PhosphorIconsStyle.light)),
          ),
          IconButton(
            icon: Icon(PhosphorIcons.shareNetwork(PhosphorIconsStyle.light)),
            onPressed: isEnabled ? onShareTap : null,
            color: Theme.of(context).colorScheme.onSurfaceVariant,
          ),
        ],
      ),
    );
  }
}

class BottomActionBarControl extends UiControl {
  final List<Widget> actions;
  final VoidCallback? onMainActionTap;

  const BottomActionBarControl({
    super.key,
    required this.actions,
    this.onMainActionTap,
    super.isEnabled,
  });

  @override
  Widget buildCore(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.all(16),
      child: Row(
        children: [
          ...actions,
          const Spacer(),
          FloatingActionButton.extended(
            onPressed: isEnabled ? onMainActionTap : null,
            icon: Icon(PhosphorIcons.plus(PhosphorIconsStyle.light)),
            label: const Text('New Task'),
            elevation: 2,
          ),
        ],
      ),
    );
  }
}

