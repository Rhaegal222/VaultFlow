import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/containers/bordered_box.dart';

/// A compact stats overview widget using [BorderedBox] design.
///
/// Displays worker statistics (total, active, executions, last exec) in a
/// horizontal row with the bordered-box-with-floating-label design.
/// Used at the top of [WorkerMenuSheet].
class WorkerStatsOverview extends StatelessWidget {
  final int totalWorkers;
  final int scheduledWorkers;
  final int totalExecutions;
  final String? lastExecution;

  const WorkerStatsOverview({
    super.key,
    required this.totalWorkers,
    required this.scheduledWorkers,
    required this.totalExecutions,
    this.lastExecution,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final lastExecDate =
        lastExecution != null ? DateTime.tryParse(lastExecution!) : null;
    final formattedLastExec = lastExecDate != null
        ? DateFormat('dd/MM HH:mm').format(lastExecDate)
        : 'Mai';

    return BorderedBox(
      label: 'Riepilogo Worker',
      borderColor: Colors.deepPurple.withValues(alpha: 0.5),
      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      child: Row(
        children: [
          Expanded(
            child: _buildStatItem(
              tt,
              cs,
              'Totali',
              totalWorkers.toString(),
              PhosphorIcons.gearSix(PhosphorIconsStyle.light),
              cs.primary,
            ),
          ),
          _buildVerticalDivider(cs),
          Expanded(
            child: _buildStatItem(
              tt,
              cs,
              'Attivi',
              scheduledWorkers.toString(),
              PhosphorIcons.checkCircle(PhosphorIconsStyle.light),
              Colors.green,
            ),
          ),
          _buildVerticalDivider(cs),
          Expanded(
            child: _buildStatItem(
              tt,
              cs,
              'Esecuzioni',
              totalExecutions.toString(),
              PhosphorIcons.repeat(PhosphorIconsStyle.light),
              Colors.blue,
            ),
          ),
          _buildVerticalDivider(cs),
          Expanded(
            child: _buildStatItem(
              tt,
              cs,
              'Ultima Exec',
              formattedLastExec,
              PhosphorIcons.clock(PhosphorIconsStyle.light),
              Colors.purple,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatItem(
    TextTheme tt,
    ColorScheme cs,
    String label,
    String value,
    IconData icon,
    Color color,
  ) {
    return Column(
      mainAxisAlignment: MainAxisAlignment.center,
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 18, color: color),
        const SizedBox(height: 4),
        Text(
          value,
          style: tt.bodyMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: color,
          ),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: tt.bodySmall?.copyWith(
            color: cs.onSurfaceVariant,
            fontSize: 10,
          ),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }

  Widget _buildVerticalDivider(ColorScheme cs) {
    return Container(
      width: 1,
      height: 40,
      margin: const EdgeInsets.symmetric(horizontal: 4),
      color: cs.outlineVariant.withValues(alpha: 0.3),
    );
  }
}

