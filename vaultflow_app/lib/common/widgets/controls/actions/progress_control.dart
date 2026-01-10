import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/vaultflow_colors.dart';

/// Indicatore di progresso personalizzato che supporta diverse varianti
enum ProgressVariant {
  circular,
  linear,
  dots,
}

/// Controllo per mostrare lo stato di caricamento/progresso
class ProgressControl extends UiControl {
  /// Valore del progresso (0.0 - 1.0). Se null, mostra progresso indeterminato
  final double? value;

  /// Variante dello stile del progress indicator
  final ProgressVariant variant;

  /// Colore principale del progresso (default: VaultFlow Primary)
  final Color? color;

  /// Colore di sfondo (traccia)
  final Color? backgroundColor;

  /// Spessore della linea (per circular e linear)
  final double strokeWidth;

  /// Messaggio opzionale da mostrare sotto l'indicatore
  final String? message;

  /// Mostra la percentuale come testo (solo se value != null)
  final bool showPercentage;

  const ProgressControl({
    super.key,
    super.label,
    this.value,
    this.variant = ProgressVariant.circular,
    this.color,
    this.backgroundColor,
    this.strokeWidth = 4.0,
    this.message,
    this.showPercentage = false,
    super.isEnabled = true,
    super.wrapWithDecorator = true,
    super.pillText,
    super.pillColor,
  });

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final effectiveColor = color ?? VaultFlowColors.primary(context);
    final effectiveBackgroundColor =
        backgroundColor ?? effectiveColor.withValues(alpha: 0.2);

    return Padding(
      padding: const EdgeInsets.all(LayoutConstants.spacing16),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          // Label principale (se presente)
          if (label != null) ...[
            Text(
              label!,
              style: tt.titleMedium?.copyWith(
                color: cs.onSurface,
                fontWeight: FontWeight.w600,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: LayoutConstants.spacing12),
          ],

          // Progress indicator
          _buildProgressIndicator(
            context,
            effectiveColor,
            effectiveBackgroundColor,
          ),

          // Percentuale o messaggio
          if (showPercentage && value != null || message != null) ...[
            const SizedBox(height: LayoutConstants.spacing12),
            if (showPercentage && value != null)
              Text(
                '${(value! * 100).toInt()}%',
                style: tt.titleLarge?.copyWith(
                  color: effectiveColor,
                  fontWeight: FontWeight.w700,
                ),
              ),
            if (message != null)
              Text(
                message!,
                style: tt.bodyMedium?.copyWith(
                  color: cs.onSurfaceVariant,
                ),
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
          ],
        ],
      ),
    );
  }

  Widget _buildProgressIndicator(
    BuildContext context,
    Color effectiveColor,
    Color effectiveBackgroundColor,
  ) {
    switch (variant) {
      case ProgressVariant.circular:
        return _buildCircularProgress(effectiveColor, effectiveBackgroundColor);
      case ProgressVariant.linear:
        return _buildLinearProgress(effectiveColor, effectiveBackgroundColor);
      case ProgressVariant.dots:
        return _buildDotsProgress(effectiveColor);
    }
  }

  Widget _buildCircularProgress(
      Color effectiveColor, Color effectiveBackgroundColor) {
    return SizedBox(
      width: 48,
      height: 48,
      child: CircularProgressIndicator(
        value: value,
        strokeWidth: strokeWidth,
        valueColor: AlwaysStoppedAnimation<Color>(effectiveColor),
        backgroundColor: effectiveBackgroundColor,
      ),
    );
  }

  Widget _buildLinearProgress(
      Color effectiveColor, Color effectiveBackgroundColor) {
    return SizedBox(
      height: strokeWidth,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(strokeWidth / 2),
        child: LinearProgressIndicator(
          value: value,
          valueColor: AlwaysStoppedAnimation<Color>(effectiveColor),
          backgroundColor: effectiveBackgroundColor,
          minHeight: strokeWidth,
        ),
      ),
    );
  }

  Widget _buildDotsProgress(Color effectiveColor) {
    return _AnimatedDots(
      color: effectiveColor,
      size: 48 / 6,
    );
  }
}

/// Widget animato per mostrare tre puntini che pulsano
class _AnimatedDots extends StatefulWidget {
  final Color color;
  final double size;

  const _AnimatedDots({
    required this.color,
    required this.size,
  });

  @override
  State<_AnimatedDots> createState() => _AnimatedDotsState();
}

class _AnimatedDotsState extends State<_AnimatedDots>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      duration: const Duration(milliseconds: 1400),
      vsync: this,
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Row(
          mainAxisSize: MainAxisSize.min,
          children: List.generate(3, (index) {
            final delay = index * 0.2;
            final value = (_controller.value - delay).clamp(0.0, 1.0);
            final scale = (1.0 - (value * 2 - 1).abs()) * 0.5 + 0.5;

            return Padding(
              padding: EdgeInsets.symmetric(horizontal: widget.size / 2),
              child: Transform.scale(
                scale: scale,
                child: Container(
                  width: widget.size,
                  height: widget.size,
                  decoration: BoxDecoration(
                    color: widget.color.withValues(
                      alpha: 0.3 + (scale * 0.7),
                    ),
                    shape: BoxShape.circle,
                  ),
                ),
              ),
            );
          }),
        );
      },
    );
  }
}

/// Variante compatta per uso inline (es. dentro button o card)
class CompactProgressIndicator extends StatelessWidget {
  final Color? color;
  final double size;
  final double strokeWidth;

  const CompactProgressIndicator({
    super.key,
    this.color,
    this.size = 20.0,
    this.strokeWidth = 2.0,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final effectiveColor = color ?? cs.primary;

    return SizedBox(
      width: size,
      height: size,
      child: CircularProgressIndicator(
        strokeWidth: strokeWidth,
        valueColor: AlwaysStoppedAnimation<Color>(effectiveColor),
      ),
    );
  }
}
