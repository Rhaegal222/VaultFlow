// widgets/horizontal_color_picker.dart (FINALE OTTIMIZZATO)
import 'package:flutter/material.dart';

class HorizontalColorPicker extends StatelessWidget {
  final Color? selectedColor;
  final ValueChanged<Color> onColorSelected;
  final List<Color>? customColors;
  final double height;
  final double colorSize;
  final double spacing;
  final double borderWidth;
  final Color? borderColor;
  final EdgeInsets? padding;

  const HorizontalColorPicker({
    super.key,
    required this.onColorSelected,
    this.selectedColor,
    this.customColors,
    this.height = 40,
    this.colorSize = 32,
    this.spacing = 12,
    this.borderWidth = 2,
    this.borderColor,
    this.padding,
  });

  static const List<Color> _defaultColors = [
    Color(0xFF42A5F5), // Blue 400
    Color(0xFFAB47BC), // Purple 400
    Color(0xFF66BB6A), // Green 400
    Color(0xFFFF7043), // Deep Orange 300
    Color(0xFFEF5350), // Red 400
    Color(0xFF26C6DA), // Cyan 400
    Color(0xFFEC407A), // Pink 400
    Color(0xFFFFCA28), // Amber 400
    Color(0xFF5C6BC0), // Indigo 400
    Color(0xFF26A69A), // Teal 400
    Color(0xFF9CCC65), // Light Green 400
    Color(0xFFFF8A65), // Deep Orange 200
    Color(0xFF8D6E63), // Brown 400
    Color(0xFF78909C), // Blue Grey 400
    Color(0xFFFFA726), // Orange 400
    Color(0xFFBA68C8), // Purple 300
  ];

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    final colors = customColors ?? _defaultColors;
    final effectiveBorderColor = borderColor ?? theme.colorScheme.primary;
    final effectivePadding =
        padding ?? const EdgeInsets.symmetric(horizontal: 16);

    return Container(
      height: height,
      padding: effectivePadding,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: colors.length,
        separatorBuilder: (context, index) => SizedBox(width: spacing),
        itemBuilder: (context, index) =>
            _buildColorItem(context, colors[index], effectiveBorderColor),
      ),
    );
  }

  Widget _buildColorItem(BuildContext context, Color color, Color borderColor) {
    final isSelected = selectedColor == color;

    return GestureDetector(
      onTap: () => onColorSelected(color),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        width: colorSize,
        height: colorSize,
        decoration: BoxDecoration(
          color: color,
          shape: BoxShape.circle,
          border: Border.all(
            color:
                isSelected ? borderColor : borderColor.withValues(alpha: 0.5),
            width: borderWidth,
          ),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: color.withValues(alpha: 0.5),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ]
              : null,
        ),
        child: isSelected
            ? Icon(
                Icons.check,
                size: colorSize * 0.5,
                color: _getContrastColor(color),
              )
            : null,
      ),
    );
  }

  /// Determina il colore del check icon per massimo contrasto
  Color _getContrastColor(Color backgroundColor) {
    final luminance = backgroundColor.computeLuminance();
    return luminance > 0.5 ? Colors.black : Colors.white;
  }
}

// Versione specializzata per il decoratore
class DecoratorColorPickerWidget extends StatelessWidget {
  final Color? selectedColor;
  final ValueChanged<Color> onColorSelected;
  final bool allowNull;
  final VoidCallback? onClearColor;

  const DecoratorColorPickerWidget({
    super.key,
    required this.onColorSelected,
    this.selectedColor,
    this.allowNull = false,
    this.onClearColor,
  });

  static const List<Color> _decoratorColors = [
    Colors.transparent,
    Color(0xFF64B5F6), // Blue 300
    Color(0xFFBA68C8), // Purple 300
    Color(0xFF81C784), // Green 300
    Color(0xFFFFB74D), // Orange 300
    Color(0xFFE57373), // Red 300
    Color(0xFF4DD0E1), // Cyan 300
    Color(0xFFF06292), // Pink 300
    Color(0xFFFFD54F), // Amber 300
    Color(0xFF7986CB), // Indigo 300
    Color(0xFF4DB6AC), // Teal 300
    Color(0xFFAED581), // Light Green 300
    Color(0xFFFFAB91), // Deep Orange 200
  ];

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        // Clear button (se allowNull è true)
        if (allowNull && onClearColor != null) ...[
          _buildClearButton(context),
          const SizedBox(width: 12),
        ],

        // Color picker
        Expanded(
          child: HorizontalColorPicker(
            selectedColor: selectedColor,
            onColorSelected: onColorSelected,
            customColors: _decoratorColors,
            height: 40,
            colorSize: 32,
            spacing: 12,
            padding: EdgeInsets.zero,
          ),
        ),
      ],
    );
  }

  Widget _buildClearButton(BuildContext context) {
    final theme = Theme.of(context);

    final isCleared = selectedColor == null;

    return GestureDetector(
      onTap: onClearColor,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        width: 32,
        height: 32,
        decoration: BoxDecoration(
          color: theme.colorScheme.surfaceContainer,
          shape: BoxShape.circle,
          border: Border.all(
            color: isCleared
                ? theme.colorScheme.primary
                : theme.colorScheme.outlineVariant.withValues(alpha: 0.5),
            width: 2,
          ),
        ),
        child: Icon(
          Icons.clear,
          size: 16,
          color: isCleared
              ? theme.colorScheme.primary
              : theme.colorScheme.onSurfaceVariant,
        ),
      ),
    );
  }
}

// Versione compatta per spazi ristretti
class CompactColorPicker extends StatelessWidget {
  final Color? selectedColor;
  final ValueChanged<Color> onColorSelected;
  final int maxVisibleColors;

  const CompactColorPicker({
    super.key,
    required this.onColorSelected,
    this.selectedColor,
    this.maxVisibleColors = 6,
  });

  static const List<Color> _compactColors = [
    Color(0xFF2196F3), // Blue
    Color(0xFF9C27B0), // Purple
    Color(0xFF4CAF50), // Green
    Color(0xFFFF9800), // Orange
    Color(0xFFF44336), // Red
    Color(0xFF00BCD4), // Cyan
    Color(0xFFE91E63), // Pink
    Color(0xFFFFC107), // Amber
  ];

  @override
  Widget build(BuildContext context) {
    final visibleColors = _compactColors.take(maxVisibleColors).toList();

    return HorizontalColorPicker(
      selectedColor: selectedColor,
      onColorSelected: onColorSelected,
      customColors: visibleColors,
      height: 32,
      colorSize: 24,
      spacing: 8,
      borderWidth: 1.5,
      padding: EdgeInsets.zero,
    );
  }
}
