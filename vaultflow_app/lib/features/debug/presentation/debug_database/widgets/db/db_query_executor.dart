// lib/features/debug/presentation/debug_database/widgets/db/db_query_executor.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/cubit/database_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/cubit/database_debug_state.dart';

/// Editor ed esecutore di query SQL da usare come body di un modal.
class DbQueryExecutor extends StatefulWidget {
  const DbQueryExecutor({super.key});

  static Future<void> show(BuildContext context) async {
    final vm = context.read<DatabaseDebugCubit>();
    await ControlDialog.show(
      context: context,
      title: 'SQL Query Executor',
      titleIcon: PhosphorIcons.database(PhosphorIconsStyle.light),
      // Passiamo il cubit al dialog perché viene creato in un nuovo route
      child: BlocProvider.value(
        value: vm,
        child: const DbQueryExecutor(),
      ),
      actions: [
        DialogAction(
          label: 'Chiudi',
          onPressed: () {}, // Chiude automaticamente
        ),
      ],
    );
  }

  @override
  State<DbQueryExecutor> createState() => _DbQueryExecutorState();
}

class _DbQueryExecutorState extends State<DbQueryExecutor> {
  late final TextEditingController _queryController;
  late final FocusNode _queryFocus;

  @override
  void initState() {
    super.initState();
    _queryController = TextEditingController(
      text: 'SELECT * FROM timestamp_sync LIMIT 10',
    );
    _queryFocus = FocusNode();
  }

  @override
  void dispose() {
    _queryController.dispose();
    _queryFocus.dispose();
    super.dispose();
  }

  void _executeQuery(BuildContext context) {
    context.read<DatabaseDebugCubit>().executeQuery(_queryController.text);
  }

  void _clearQuery() {
    _queryController.clear();
    _queryFocus.requestFocus();
  }

  Widget _exampleChip(String query) {
    return ActionChip(
      label: Text(
        query.length > 50 ? '${query.substring(0, 50)}...' : query,
        style: const TextStyle(fontSize: 11),
      ),
      onPressed: () => _queryController.text = query,
      visualDensity: VisualDensity.compact,
      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 0),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return BlocBuilder<DatabaseDebugCubit, DatabaseDebugState>(
      builder: (context, state) {
        final isExecuting = state is DatabaseDebugQueryExecuting;

        return Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            TextControl(
              label: 'Query SQL',
              controller: _queryController,
              focusNode: _queryFocus,
              placeholder: 'SELECT * FROM timestamp_sync WHERE ...',
              isEnabled: !isExecuting,
              keyboardType: TextInputType.multiline,
              textInputAction: TextInputAction.newline,
              maxLines: 6,
              minLines: 3,
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ControlButton(
                    label: isExecuting ? 'Esecuzione...' : 'Esegui',
                    icon: isExecuting
                        ? PhosphorIcons.circleNotch(PhosphorIconsStyle.light)
                        : PhosphorIcons.play(PhosphorIconsStyle.light),
                    variant: ButtonVariant.filled,
                    onPressed:
                        isExecuting ? null : () => _executeQuery(context),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: ControlButton(
                    label: 'Pulisci',
                    variant: ButtonVariant.outlined,
                    onPressed: _clearQuery,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 24),
            Text(
              'Esempi',
              style: theme.textTheme.titleSmall?.copyWith(
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: _exampleQueries.map(_exampleChip).toList(),
            ),
          ],
        );
      },
    );
  }

  final List<String> _exampleQueries = [
    'SELECT * FROM timestamp_sync ORDER BY id DESC LIMIT 10',
    'SELECT * FROM timestamp_sync WHERE sync_status = \'pending_start\'',
    'SELECT * FROM log_entries ORDER BY timestamp DESC LIMIT 20',
    'SELECT COUNT(*) as total FROM timestamp_sync',
  ];
}

