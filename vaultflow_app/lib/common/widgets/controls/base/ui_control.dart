// lib/core/ui/controls/base/ui_control.dart

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/common/widgets/controls/base/access_policy.dart';
import 'package:vaultflow_app/common/widgets/controls/base/control_decoration.dart';
import 'package:vaultflow_app/common/widgets/controls/base/control_size.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/user_profile/user_profile_state.dart';

/// Base astratta per tutti i controlli UI.
/// Gestisce label/stato e wrapping con decorator/pill.
/// Supporta anche requiredPermissions/accessPolicy per l'accesso unificato.
@immutable
abstract class UiControl extends StatelessWidget {
  final String? label;
  final bool isEnabled;
  final bool isDestructive;
  final bool wrapWithDecorator;
  final String? pillText;
  final Color? pillColor;
  final ControlSize size;

  /// Permessi richiesti per mostrare/abilitare il controllo.
  final Set<String> requiredPermissions;

  /// Comportamento quando i permessi non sono soddisfatti.
  final AccessPolicy accessPolicy;

  const UiControl({
    super.key,
    this.label,
    this.isEnabled = true,
    this.isDestructive = false,
    this.wrapWithDecorator = true,
    this.pillText,
    this.pillColor,
    this.size = ControlSize.full,
    this.requiredPermissions = const {},
    this.accessPolicy = AccessPolicy.hide,
  });

  /// Implementato dalle sottoclassi con il contenuto specifico del controllo.
  /// Il contenuto sarà wrappato con i decorator/pill dal base.
  Widget buildCore(BuildContext context);

  @override
  Widget build(BuildContext context) {
    // 1. Costruisci il core del controllo
    final core = buildCore(context);

    // 2. Applica l'eventuale decorator/pill
    final Widget decorated = wrapWithDecorator
        ? (pillText != null
            ? Stack(
                children: [
                  core.applyControlWrapper(
                    context: context,
                    wrapWithDecorator: wrapWithDecorator,
                  ),
                  Positioned(
                    right: LayoutConstants.spacing16,
                    top: LayoutConstants.spacing6,
                    child: ControlPill(text: pillText!, color: pillColor),
                  ),
                ],
              )
            : core.applyControlWrapper(
                context: context,
                wrapWithDecorator: wrapWithDecorator,
              ))
        : core;

    // 3. Verifica accesso unificato (tramite UserProfileCubit)
    return BlocBuilder<UserProfileCubit, UserProfileState>(
      builder: (context, state) {
        bool allowed = true;
        if (requiredPermissions.isNotEmpty) {
          if (state is UserProfileLoaded) {
            allowed = requiredPermissions
                .any((p) => state.user.permissions.contains(p));
          } else {
            // Se non caricato, default a false se ci sono permessi richiesti
            allowed = false;
          }
        }

        // Nascondi completamente se policy è hide e non consentito
        if (!allowed && accessPolicy == AccessPolicy.hide) {
          return const SizedBox.shrink();
        }

        // 4. Applica disable "esterno" quando negato o quando il controllo è disabilitato
        final bool effectiveEnabled = isEnabled && allowed;

        Widget guarded = decorated;
        if (!effectiveEnabled) {
          guarded = AbsorbPointer(
            absorbing: true,
            child: Opacity(
              opacity: 0.6,
              child: decorated,
            ),
          );
        }

        return _wrapWithSizing(guarded);
      },
    );
  }

  Widget _wrapWithSizing(Widget child) {
    return switch (size) {
      ControlSize.half => child,
      ControlSize.flexible => IntrinsicWidth(child: child),
      ControlSize.full => child,
      ControlSize.value => child,
    };
  }
}

