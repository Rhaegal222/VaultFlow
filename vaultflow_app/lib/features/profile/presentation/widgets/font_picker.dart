import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/fonts/font_config.dart';
import 'package:vaultflow_app/core/fonts/font_cubit.dart';
import 'package:vaultflow_app/core/fonts/font_state.dart';

/// Widget to select and preview fonts
class FontPicker extends StatelessWidget {
  const FontPicker({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<FontCubit, FontState>(
      builder: (context, state) {
        final currentFont =
            state is FontLoaded ? state.fontFamily : FontConfig.defaultFont;

        return Column(
          children: FontConfig.availableFonts.map((font) {
            final isSelected = font.name == currentFont;
            return _FontOptionTile(
              font: font,
              isSelected: isSelected,
              onTap: () {
                context.read<FontCubit>().setFont(font.name);
              },
            );
          }).toList(),
        );
      },
    );
  }
}

class _FontOptionTile extends StatelessWidget {
  final AvailableFont font;
  final bool isSelected;
  final VoidCallback onTap;

  const _FontOptionTile({
    required this.font,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          child: Row(
            children: [
              Container(
                width: 44,
                height: 44,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: isSelected
                      ? cs.primaryContainer
                      : cs.surfaceContainerHigh,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  'Aa',
                  style: TextStyle(
                    fontFamily: font.name,
                    fontSize: 18,
                    fontWeight: FontWeight.w600,
                    color: isSelected ? cs.primary : cs.onSurfaceVariant,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      font.displayName,
                      style: TextStyle(
                        fontFamily: font.name,
                        fontSize: 16,
                        fontWeight:
                            isSelected ? FontWeight.w600 : FontWeight.w500,
                        color: isSelected ? cs.primary : cs.onSurface,
                      ),
                    ),
                    Text(
                      font.description,
                      style: theme.textTheme.bodySmall?.copyWith(
                        color: cs.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
              ),
              if (isSelected)
                Icon(Icons.check_circle, color: cs.primary, size: 24),
            ],
          ),
        ),
      ),
    );
  }
}

