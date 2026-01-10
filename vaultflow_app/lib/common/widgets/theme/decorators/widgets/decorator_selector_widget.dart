import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_base.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_notifier.dart';
import 'package:provider/provider.dart';

class DecoratorSelectorWidget extends StatelessWidget {
  const DecoratorSelectorWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return Consumer<DecoratorNotifier>(
      builder: (_, notifier, __) {
        final decorators = notifier.availableDecorators;

        if (decorators.isEmpty) {
          return Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(
                  Icons.error_outline,
                  size: 48,
                  color: Theme.of(
                    context,
                  ).colorScheme.onSurfaceVariant.withValues(alpha: 0.5),
                ),
                const SizedBox(height: 16),
                const Text('Nessun decoratore disponibile'),
              ],
            ),
          );
        }

        return _buildPresetGrid(context, notifier, decorators);
      },
    );
  }

  Widget _buildPresetGrid(
    BuildContext context,
    DecoratorNotifier notifier,
    List<DecoratorConfigBase> decorators,
  ) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final allOptions = <_DecoratorOption>[
      _DecoratorOption.none(),
      ...decorators.map((d) => _DecoratorOption.fromConfig(d)),
    ];

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        mainAxisSpacing: 16,
        crossAxisSpacing: 16,
        childAspectRatio: 1.1,
      ),
      itemCount: allOptions.length,
      itemBuilder: (context, index) {
        final option = allOptions[index];
        final isSelected = option.type == notifier.currentType ||
            (option.type == 'none' && notifier.current == null);

        return _buildPresetCard(
          tt: tt,
          cs: cs,
          option: option,
          isSelected: isSelected,
          onTap: () {
            if (option.type == 'none') {
              notifier.setNone();
            } else {
              notifier.setType(option.type);
            }
          },
        );
      },
    );
  }

  Widget _buildPresetCard({
    required ColorScheme cs,
    required TextTheme tt,
    required _DecoratorOption option,
    required bool isSelected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 300),
        curve: Curves.easeOutCubic,
        decoration: BoxDecoration(
          gradient: isSelected
              ? LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: option.gradientColors.isNotEmpty
                      ? option.gradientColors
                      : [cs.primary, cs.primaryContainer],
                )
              : null,
          color: isSelected ? null : cs.surfaceContainerLow,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: isSelected
                ? Colors.transparent
                : cs.outlineVariant.withValues(alpha: 0.5),
            width: isSelected ? 0 : 1,
          ),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: (option.gradientColors.isNotEmpty
                            ? option.gradientColors.last
                            : cs.primary)
                        .withValues(alpha: 0.3),
                    blurRadius: 12,
                    offset: const Offset(0, 4),
                  ),
                ]
              : null,
        ),
        child: Stack(
          children: [
            // Pattern decorativo di sfondo per le card selezionate
            if (isSelected)
              Positioned.fill(
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(20),
                  child: Stack(
                    children: [
                      // Pattern a griglia sottile
                      Positioned.fill(
                        child: CustomPaint(
                          painter: _CardPatternPainter(
                            color: Colors.white.withValues(alpha: 0.1),
                          ),
                        ),
                      ),
                      // Icona grande semi-trasparente
                      Positioned(
                        right: -15,
                        bottom: -15,
                        child: Icon(
                          option.icon,
                          size: 70,
                          color: Colors.white.withValues(alpha: 0.15),
                        ),
                      ),
                    ],
                  ),
                ),
              ),

            // Contenuto principale
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Header con icona e badge di selezione
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Container(
                        width: 44,
                        height: 44,
                        decoration: BoxDecoration(
                          color: isSelected
                              ? Colors.white.withValues(alpha: 0.25)
                              : cs.primaryContainer,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: isSelected
                                ? Colors.transparent
                                : cs.outlineVariant.withValues(alpha: 0.5),
                            width: isSelected ? 0 : 1,
                          ),
                        ),
                        child: Icon(
                          option.icon,
                          size: 22,
                          color: isSelected ? Colors.white : cs.primary,
                        ),
                      ),
                      if (isSelected)
                        Container(
                          width: 28,
                          height: 28,
                          decoration: const BoxDecoration(
                            color: Colors.white,
                            shape: BoxShape.circle,
                          ),
                          child: Icon(
                            Icons.check_rounded,
                            size: 18,
                            color: option.gradientColors.isNotEmpty
                                ? option.gradientColors.last
                                : cs.primary,
                          ),
                        ),
                    ],
                  ),

                  const Spacer(),

                  // Testo principale
                  Text(
                    option.displayName,
                    style: tt.titleSmall?.copyWith(
                      fontWeight: FontWeight.w600,
                      color: isSelected ? Colors.white : cs.onSurface,
                    ),
                  ),

                  const SizedBox(height: 4),

                  Text(
                    option.description,
                    style: tt.bodySmall?.copyWith(
                      color: isSelected
                          ? Colors.white.withValues(alpha: 0.85)
                          : cs.onSurfaceVariant,
                      height: 1.3,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Classe helper per le opzioni del selettore
class _DecoratorOption {
  final String type;
  final String displayName;
  final String description;
  final IconData icon;
  final List<Color> gradientColors;

  const _DecoratorOption({
    required this.type,
    required this.displayName,
    required this.description,
    required this.icon,
    required this.gradientColors,
  });

  factory _DecoratorOption.fromConfig(DecoratorConfigBase config) {
    return _DecoratorOption(
      type: config.type,
      displayName: config.displayName,
      description: config.description,
      icon: config.icon,
      gradientColors: config.gradientColors,
    );
  }

  factory _DecoratorOption.none() {
    return _DecoratorOption(
      type: 'none',
      displayName: 'Nessuno',
      description: 'Design minimalista senza effetti',
      icon: Icons.do_not_disturb_outlined,
      gradientColors: [Colors.grey.shade300, Colors.grey.shade500],
    );
  }
}

// Custom painter per il pattern decorativo delle card
class _CardPatternPainter extends CustomPainter {
  final Color color;

  _CardPatternPainter({required this.color});

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..strokeWidth = 0.5;

    const spacing = 15.0;

    // Linee diagonali per creare un pattern a rombi
    for (double i = -size.height; i < size.width + size.height; i += spacing) {
      canvas.drawLine(
        Offset(i, 0),
        Offset(i + size.height, size.height),
        paint,
      );
    }

    for (double i = -size.height; i < size.width + size.height; i += spacing) {
      canvas.drawLine(
        Offset(i, size.height),
        Offset(i + size.height, 0),
        paint,
      );
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

