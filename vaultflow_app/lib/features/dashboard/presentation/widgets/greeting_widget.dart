import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/display/status_badge_control.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class GreetingWidget extends StatelessWidget {
  final String userName;
  final int anomalyPercentage;

  const GreetingWidget({
    super.key,
    required this.userName,
    this.anomalyPercentage = 0,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;
    final l10n = context.l10n;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 8),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      l10n.dashboard_greeting,
                      style: tt.bodyLarge?.copyWith(
                        color: cs.onSurfaceVariant,
                        fontSize: 18,
                      ),
                    ),
                    Text(
                      userName,
                      style: tt.displaySmall?.copyWith(
                        fontWeight: FontWeight.bold,
                        color: cs.onSurface,
                        fontSize: 32,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              if (anomalyPercentage > 0)
                StatusBadgeControl(
                  status: l10n.dashboard_anomaly(anomalyPercentage),
                  variant: BadgeVariant.filled,
                  customColor: cs.error,
                  uppercase: false,
                ),
            ],
          ),
        ),
      ],
    );
  }
}

