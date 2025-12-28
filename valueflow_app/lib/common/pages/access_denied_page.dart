import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow/app/routing/navigation/navigation_service.dart';
import 'package:vaultflow/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow/core/routing/routes.dart';

class AccessDeniedPage extends StatelessWidget {
  const AccessDeniedPage({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final accent = cs.error;

    return Scaffold(
      body: LayoutBuilder(
        builder: (context, constraints) => SingleChildScrollView(
          physics: const BouncingScrollPhysics(),
          child: ConstrainedBox(
            constraints: BoxConstraints(minHeight: constraints.maxHeight),
            child: Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 560),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 88,
                        height: 88,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: accent.withValues(alpha: 0.10),
                        ),
                        child: Icon(
                            PhosphorIcons.prohibit(PhosphorIconsStyle.light),
                            size: 44,
                            color: accent),
                      ),
                      const SizedBox(height: 16),
                      Text('Accesso Negato',
                          textAlign: TextAlign.center,
                          style: tt.titleLarge
                              ?.copyWith(fontWeight: FontWeight.w700)),
                      const SizedBox(height: 4),
                      Text('Permessi insufficienti',
                          textAlign: TextAlign.center,
                          style: tt.bodySmall
                              ?.copyWith(color: cs.onSurfaceVariant)),
                      const SizedBox(height: 10),
                      Text(
                          'Non hai i permessi necessari per visualizzare questa pagina.',
                          textAlign: TextAlign.center,
                          style: tt.bodyMedium),
                      const SizedBox(height: 24),
                      ControlButton(
                        label: 'Torna indietro',
                        onPressed: () =>
                            NavigationService.I.goSafe(AppRoutes.dashboard),
                        variant: ButtonVariant.outlined,
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
