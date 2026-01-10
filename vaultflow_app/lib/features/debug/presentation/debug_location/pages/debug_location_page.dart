import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/cubit/location_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/cubit/location_debug_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/widgets/actions_widget.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/widgets/gps_status_widget.dart';
// import 'package:vaultflow_app/features/debug/presentation/debug_location/widgets/location_map_widget.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/widgets/technical_details_widget.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class DebugLocationPage extends StatelessWidget {
  const DebugLocationPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<LocationDebugCubit>(
      create: (_) => GetIt.I<LocationDebugCubit>()..initialize(),
      child: const _DebugLocationView(),
    );
  }
}

class _DebugLocationView extends StatelessWidget {
  const _DebugLocationView();

  @override
  Widget build(BuildContext context) {
    // Watch for state changes to determine loading/error status
    final state = context.watch<LocationDebugCubit>().state;

    // Default empty info for initial state to avoid null checks or use state checking
    // Ideally, we handle loading state in TiledPageScaffold or body content

    return TiledPageScaffold(
      title: context.l10n.debug_location_title,
      showBackButton: true,
      loading: state is LocationDebugLoading,
      onRefresh: () async {
        await context.read<LocationDebugCubit>().refresh();
      },
      errorListener: (scaffold) {
        if (state is LocationDebugError) {
          // In a real scenario, TiledPageScaffold doesn't automatically show error dialogs
          // unless wired up. But we can render an error widget in the body if needed.
          // However, TiledPageScaffold expects 'groups'.
          // If error, we might want to return a different body or show a dialog.
          // The protocol suggests using ControlDialog or similar, but for full page error?
          // The existing code returned a centered Error column.
          // Let's stick to returning TiledPageScaffold and handle error content.
          return scaffold;
        }
        return scaffold;
      },
      // If error, we can display empty groups or a specific error group?
      // Or we can return a different widget entirely.
      // But PageScaffold is the consistent shell.
      // Let's implement body logic:
      groups: _buildGroups(context, state),
    );
  }

  List<List<Widget>> _buildGroups(
      BuildContext context, LocationDebugState state) {
    if (state is LocationDebugError) {
      return [
        [
          Center(
            child: Column(
              children: [
                Icon(PhosphorIcons.warningCircle(PhosphorIconsStyle.light),
                    size: 48, color: Theme.of(context).colorScheme.error),
                const SizedBox(height: 16),
                Text(
                  context.l10n.debug_location_error(state.message),
                  textAlign: TextAlign.center,
                  style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                        color: Theme.of(context).colorScheme.error,
                      ),
                ),
                const SizedBox(height: 16),
                FilledButton.icon(
                  onPressed: () =>
                      context.read<LocationDebugCubit>().initialize(),
                  icon: Icon(
                      PhosphorIcons.arrowClockwise(PhosphorIconsStyle.light)),
                  label: Text(context.l10n.debug_location_retry),
                ),
              ],
            ),
          )
        ]
      ];
    }

    if (state is LocationDebugLoaded) {
      return [
        [
          GpsStatusWidget(info: state.info),
          // LocationMapWidget(info: state.info),
        ],
        [
          TechnicalDetailsWidget(position: state.info.position),
        ],
        [
          ActionsWidget(
            info: state.info,
            isLoading: false, // Loading handled by scaffold
            onRefresh: () => context.read<LocationDebugCubit>().refresh(),
            onSend: () => context.read<LocationDebugCubit>().sendPosition(),
          ),
        ],
      ];
    }

    // Fallback for loading or initial
    return [];
  }
}

