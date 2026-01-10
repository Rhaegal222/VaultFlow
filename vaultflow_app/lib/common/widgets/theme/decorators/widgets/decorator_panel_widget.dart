import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/colors.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_interfaces.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_notifier.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/widgets/decorator_color_picker_widget.dart';
import 'package:provider/provider.dart';

class DecoratorPanelWidget extends StatelessWidget {
  const DecoratorPanelWidget({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;

    return Consumer<DecoratorNotifier>(
      builder: (_, notifier, __) {
        final current = notifier.current;

        if (current == null) {
          return _buildEmptyState(tt, cs);
        }

        return SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Preview migliorato
              _buildBetterPreview(cs, current),

              const SizedBox(height: 8),

              // Controlli dinamici basati su interfacce
              _buildCompactControls(context, current, notifier),
            ],
          ),
        );
      },
    );
  }

  Widget _buildEmptyState(TextTheme tt, ColorScheme cs) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 64,
              height: 64,
              decoration: BoxDecoration(
                color: cs.primaryContainer,
                borderRadius: BorderRadius.circular(16),
              ),
              child: Icon(Icons.tune, size: 32, color: cs.primary),
            ),
            const SizedBox(height: 16),
            Text(
              'Seleziona un decoratore',
              style: tt.titleMedium?.copyWith(
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'per personalizzare gli effetti',
              style: tt.bodySmall?.copyWith(
                color: cs.onSurfaceVariant,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildBetterPreview(ColorScheme cs, dynamic current) {
    // Get palette from theme brightness
    final palette =
        cs.brightness == Brightness.light ? lightPalette : darkPalette;
    return SizedBox(
      height: 100,
      child: Stack(
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
                color: cs.surfaceContainerLow,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(
                  color: cs.outlineVariant.withValues(alpha: 0.5),
                )),
            child: Row(
              children: [
                // Menu laterale
                Expanded(
                  flex: 1,
                  child: current.applyTo(
                    Container(
                      height: double.infinity,
                      decoration: BoxDecoration(
                        color: cs.surface,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(6),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              height: 16,
                              decoration: BoxDecoration(
                                color: cs.primary.withValues(alpha: 0.2),
                                borderRadius: BorderRadius.circular(3),
                              ),
                            ),
                            const SizedBox(height: 4),
                            Container(
                              height: 8,
                              decoration: BoxDecoration(
                                color: cs.onSurface.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(2),
                              ),
                            ),
                            const SizedBox(height: 2),
                            Container(
                              height: 8,
                              decoration: BoxDecoration(
                                color: cs.onSurface.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(2),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),

                const SizedBox(width: 8),

                // Card principale
                Expanded(
                  flex: 2,
                  child: current.applyTo(
                    Container(
                      height: double.infinity,
                      decoration: BoxDecoration(
                        color: cs.surface,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(8),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Row(
                              children: [
                                Container(
                                  width: 16,
                                  height: 16,
                                  decoration: BoxDecoration(
                                    color: cs.primary,
                                    borderRadius: BorderRadius.circular(3),
                                  ),
                                ),
                                const SizedBox(width: 6),
                                Expanded(
                                  child: Container(
                                    height: 6,
                                    decoration: BoxDecoration(
                                      color:
                                          cs.onSurface.withValues(alpha: 0.3),
                                      borderRadius: BorderRadius.circular(3),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Container(
                              height: 4,
                              width: double.infinity,
                              decoration: BoxDecoration(
                                color: cs.onSurface.withValues(alpha: 0.15),
                                borderRadius: BorderRadius.circular(2),
                              ),
                            ),
                            const SizedBox(height: 3),
                            Container(
                              height: 4,
                              width: double.infinity,
                              decoration: BoxDecoration(
                                color: cs.onSurface.withValues(alpha: 0.15),
                                borderRadius: BorderRadius.circular(2),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),

                const SizedBox(width: 8),

                // Notification card
                SizedBox(
                  width: 50,
                  child: current.applyTo(
                    Container(
                      height: double.infinity,
                      decoration: BoxDecoration(
                        color: cs.surface,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(6),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              width: 12,
                              height: 12,
                              decoration: BoxDecoration(
                                color: palette.notificationSuccess,
                                borderRadius: BorderRadius.circular(6),
                              ),
                            ),
                            const SizedBox(height: 4),
                            Container(
                              width: 25,
                              height: 3,
                              decoration: BoxDecoration(
                                color: cs.onSurface.withValues(alpha: 0.2),
                                borderRadius: BorderRadius.circular(1.5),
                              ),
                            ),
                            const SizedBox(height: 2),
                            Container(
                              width: 15,
                              height: 3,
                              decoration: BoxDecoration(
                                color: cs.onSurface.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(1.5),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCompactControls(
    BuildContext context,
    dynamic current,
    DecoratorNotifier notifier,
  ) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
          color: cs.surfaceContainerLow,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: cs.outlineVariant.withValues(alpha: 0.5),
          )),
      child: Column(
        children: [
          // Controlli dinamici basati su interfacce
          _buildDynamicControls(context, current, notifier),

          // Color picker se supportato
          if (current is ITintColorDecorator) ...[
            const SizedBox(height: 16),
            DecoratorColorPickerWidget(
              selectedColor: current.tintColor,
              onColorSelected: (color) =>
                  notifier.updateConfig(current.copyWith(tintColor: color)),
              onClearColor: () =>
                  notifier.updateConfig(current.copyWith(tintColor: null)),
            ),
          ],
        ],
      ),
    );
  }

  /// Costruisce dinamicamente i controlli basandosi sulle interfacce implementate
  Widget _buildDynamicControls(
    BuildContext context,
    dynamic current,
    DecoratorNotifier notifier,
  ) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;

    final controls = <Widget>[];
    // Intensità
    if (current is IIntensityDecorator) {
      controls.add(
        _buildCompactSlider(
          context,
          'Intensità',
          current.intensity,
          0.0,
          1.0,
          (value) => notifier.updateConfig(current.copyWith(intensity: value)),
        ),
      );
    }

    // Trasparenza
    if (current is ITransparencyDecorator) {
      controls.add(
        _buildCompactSlider(
          context,
          'Trasparenza',
          current.transparency,
          0.1,
          1.0,
          (value) =>
              notifier.updateConfig(current.copyWith(transparency: value)),
        ),
      );
    }

    // Blur
    if (current is IBlurDecorator) {
      controls.add(
        _buildCompactSlider(
          context,
          'Forza Blur',
          current.blurStrength,
          0.1,
          2.0,
          (value) =>
              notifier.updateConfig(current.copyWith(blurStrength: value)),
        ),
      );
    }

    // Border Radius
    if (current is IBorderRadiusDecorator) {
      controls.add(
        _buildCompactSlider(
          context,
          'Border Radius',
          current.borderRadius,
          0.0,
          50.0,
          (value) =>
              notifier.updateConfig(current.copyWith(borderRadius: value)),
          isInt: true,
        ),
      );
    }

    // Border Width
    if (current is IBorderWidthDecorator) {
      controls.add(
        _buildCompactSlider(
          context,
          'Border Width',
          current.borderWidth,
          0.0,
          8.0,
          (value) =>
              notifier.updateConfig(current.copyWith(borderWidth: value)),
          isInt: true,
        ),
      );
    }

    // Noise
    if (current is INoiseDecorator) {
      controls.add(
        _buildCompactSlider(
          context,
          'Noise',
          current.noiseOpacity,
          0.0,
          0.1,
          (value) =>
              notifier.updateConfig(current.copyWith(noiseOpacity: value)),
        ),
      );
    }

    // Animation Speed
    if (current is IAnimationSpeedDecorator) {
      controls.add(
        _buildCompactSlider(
          context,
          'Velocità Animazione',
          current.animationSpeed,
          0.1,
          3.0,
          (value) =>
              notifier.updateConfig(current.copyWith(animationSpeed: value)),
        ),
      );
    }

    // Boolean controls
    if (current is IBooleanDecorator) {
      controls.add(
        _buildBooleanControl(
          tt,
          cs,
          'Mostra Bordo',
          current.hasBorder,
          (value) => notifier.updateConfig(current.copyWith(hasBorder: value)),
        ),
      );
    }

    if (current is IPressedDecorator) {
      controls.add(
        _buildBooleanControl(
          tt,
          cs,
          'Pressed',
          current.isPressed,
          (value) => notifier.updateConfig(current.copyWith(isPressed: value)),
        ),
      );
    }

    if (current is IInvertedDecorator) {
      controls.add(
        _buildBooleanControl(
          tt,
          cs,
          'Invertito',
          current.isInverted,
          (value) => notifier.updateConfig(current.copyWith(isInverted: value)),
        ),
      );
    }

    return Column(children: controls);
  }

  Widget _buildCompactSlider(
    BuildContext context,
    String label,
    double value,
    double min,
    double max,
    ValueChanged<double> onChanged, {
    bool isInt = false,
  }) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    final cs = theme.colorScheme;
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        children: [
          // Label
          SizedBox(
            width: 85,
            child: Text(
              label,
              style: tt.labelMedium?.copyWith(
                fontWeight: FontWeight.w500,
              ),
            ),
          ),

          // Slider
          Expanded(
            child: SliderTheme(
              data: SliderTheme.of(context).copyWith(
                trackHeight: 2,
                thumbShape: const RoundSliderThumbShape(enabledThumbRadius: 6),
                overlayShape: const RoundSliderOverlayShape(overlayRadius: 12),
                activeTrackColor: cs.primary,
                inactiveTrackColor: cs.outline.withValues(alpha: 0.3),
                thumbColor: cs.primary,
                overlayColor: cs.primary.withValues(alpha: 0.1),
              ),
              child: Slider(
                value: value.clamp(min, max),
                min: min,
                max: max,
                divisions: isInt ? (max - min).round() : null,
                onChanged: onChanged,
              ),
            ),
          ),

          // Value display
          Container(
            width: 45,
            alignment: Alignment.centerRight,
            child: Text(
              isInt ? value.round().toString() : value.toStringAsFixed(2),
              style: tt.labelSmall?.copyWith(
                fontWeight: FontWeight.w500,
                color: cs.onSurfaceVariant,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBooleanControl(
    TextTheme tt,
    ColorScheme cs,
    String label,
    bool value,
    ValueChanged<bool> onChanged,
  ) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        children: [
          Expanded(
            child: Text(
              label,
              style: tt.labelMedium?.copyWith(
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
          Switch.adaptive(
            value: value,
            onChanged: onChanged,
            materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
          ),
        ],
      ),
    );
  }
}

