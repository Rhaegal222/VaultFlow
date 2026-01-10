import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/navigation_bars/nav_bar_style.dart'
    as presentation;
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart'
    as domain;
import 'package:vaultflow_app/features/profile/presentation/cubit/navigation_bar_style_cubit.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/navigation_bar_style_state.dart';
import 'package:vaultflow_app/features/profile/presentation/widgets/navigation_bar_style_picker_widget.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class CustomizationsNavbarPage extends StatelessWidget {
  const CustomizationsNavbarPage({super.key});

  @override
  Widget build(BuildContext context) {
    return const _CustomizationsNavbarView();
  }
}

class _CustomizationsNavbarView extends StatelessWidget {
  const _CustomizationsNavbarView();

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;

    // Spaziature condivise
    const double horizontalPadding = 24.0;
    const double sectionSpacing = 8.0;
    const double textSpacing = 0.0;

    return BlocBuilder<NavigationBarStyleCubit, NavigationBarStyleState>(
      builder: (context, state) {
        Widget body;

        if (state is NavigationBarStyleLoaded) {
          body = Padding(
            padding: const EdgeInsets.symmetric(horizontal: horizontalPadding),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                // Spazio sopra
                const SizedBox(height: sectionSpacing),

                // Selettore di stile
                _AnimatedSection(
                  delay: 0.3,
                  child: NavigationBarStylePickerWidget(
                    selectedStyle: _mapToPresentation(state.style),
                    onChanged: (presentationStyle) {
                      final domainStyle = _mapToDomain(presentationStyle);
                      context
                          .read<NavigationBarStyleCubit>()
                          .selectStyle(domainStyle);
                    },
                  ),
                ),

                // Spazio sotto picker
                const SizedBox(height: sectionSpacing),

                // Descrizione
                _AnimatedSection(
                  delay: 0.1,
                  child: Text(
                    context.l10n.profile_navbar_description,
                    textAlign: TextAlign.justify,
                    style: tt.bodyMedium?.copyWith(
                      color: cs.onSurfaceVariant,
                    ),
                  ),
                ),

                // Spazio sotto testo
                const SizedBox(height: textSpacing),
              ],
            ),
          );
        } else if (state is NavigationBarStyleLoading ||
            state is NavigationBarStyleInitial) {
          body = const Center(child: CircularProgressIndicator());
        } else {
          body = Center(child: Text(context.l10n.profile_navbar_error));
        }

        return PageScaffold(
          title: context.l10n.profile_navbar_title,
          showBackButton: true,
          body: body,
        );
      },
    );
  }

  presentation.NavBarStyle _mapToPresentation(domain.NavigationBarStyle style) {
    switch (style) {
      case domain.NavigationBarStyle.standard:
        return presentation.NavBarStyle.standard;
      case domain.NavigationBarStyle.rounded:
        return presentation.NavBarStyle.pill;
      case domain.NavigationBarStyle.dot:
        return presentation.NavBarStyle.pillWithDot;
      case domain.NavigationBarStyle.attached:
        return presentation.NavBarStyle.attached;
    }
  }

  domain.NavigationBarStyle _mapToDomain(presentation.NavBarStyle style) {
    switch (style) {
      case presentation.NavBarStyle.standard:
        return domain.NavigationBarStyle.standard;
      case presentation.NavBarStyle.pill:
        return domain.NavigationBarStyle.rounded;
      case presentation.NavBarStyle.pillWithDot:
        return domain.NavigationBarStyle.dot;
      case presentation.NavBarStyle.attached:
        return domain.NavigationBarStyle.attached;
    }
  }
}

/// Helper widget for staggered fade and slide-in animations.
class _AnimatedSection extends StatelessWidget {
  final Widget child;
  final double delay;

  const _AnimatedSection({required this.child, this.delay = 0.0});

  @override
  Widget build(BuildContext context) {
    const duration = Duration(milliseconds: 600);

    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.0, end: 1.0),
      duration: Duration(
        milliseconds: duration.inMilliseconds + (delay * 1000).toInt(),
      ),
      curve: Curves.easeOut,
      builder: (context, value, widget) {
        final progress = Curves.decelerate.transform(
          (value - delay).clamp(0.0, 1.0),
        );
        return Opacity(
          opacity: progress,
          child: Transform.translate(
            offset: Offset(0, 20 * (1 - progress)),
            child: widget,
          ),
        );
      },
      child: child,
    );
  }
}

